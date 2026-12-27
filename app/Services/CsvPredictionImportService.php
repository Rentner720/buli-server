<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Prediction;
use App\Models\TablePrediction;
use App\Models\Team;
use App\Models\User;
use App\Models\UserSeason;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Imports one matchday from "Name";"TipperID";"FCB - VFB";... */
class CsvPredictionImportService
{
    public function __construct(
        private PredictionScoringService $scoring,
        private SettlementRecalculationService $settlements,
        private RetroactiveChangeService $changes,
    ) {
    }

    /**
     * Splits a file at lines containing only a matchday number. A file
     * without such lines is one block for $fallback.
     *
     * @return array<int, array{columns: array<int, string>, rows: array<int, array>}>
     */
    public function parseFile(string $csv, int $fallback): array
    {
        if (!mb_check_encoding($csv, 'UTF-8')) {
            $csv = mb_convert_encoding($csv, 'UTF-8', 'Windows-1252');
        }

        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);

        if (preg_match('/^"?Spieltag"?;/', $csv)) {
            return $this->parseList($csv);
        }

        $blocks = [];
        $current = null;

        foreach (preg_split('/\R/', $csv) as $number => $line) {
            if (preg_match('/^[\s";]*(\d{1,2})[\s";]*$/', $line, $m)) {
                $current = (int) $m[1];

                if (isset($blocks[$current])) {
                    throw new InvalidArgumentException("Spieltag {$current} kommt doppelt vor.");
                }

                $blocks[$current] = ['start' => $number + 1, 'lines' => []];
            } elseif (trim($line, "; \t\"") !== '') {
                $current ??= $fallback;
                $blocks[$current] ??= ['start' => $number, 'lines' => []];
                $blocks[$current]['lines'][$number] = $line;
            }
        }

        if (!$blocks) {
            throw new InvalidArgumentException('Die Datei ist leer.');
        }

        $result = [];

        foreach ($blocks as $matchday => $block) {
            try {
                $result[$matchday] = $this->parse(implode("\n", $block['lines']));
            } catch (InvalidArgumentException $e) {
                throw new InvalidArgumentException("Spieltag {$matchday}: ".$e->getMessage());
            }
        }

        ksort($result);

        return $result;
    }

    /** One tip per row: Spieltag;Spiel;Heim;Gast;Name;TipperID;Tipp;Tipp Heim;Tipp Gast */
    private function parseList(string $csv): array
    {
        $lines = preg_split('/\R/', $csv);
        $header = array_map('trim', str_getcsv(array_shift($lines), ';', '"', ''));
        $missing = array_diff(['Spieltag', 'Heim', 'Gast', 'Name', 'TipperID', 'Tipp Heim', 'Tipp Gast'], $header);

        if ($missing) {
            throw new InvalidArgumentException('Fehlende Spalten: '.implode(', ', $missing));
        }

        $blocks = [];

        foreach ($lines as $number => $line) {
            if (trim($line, "; \t\"") === '') {
                continue;
            }

            $where = 'Zeile '.($number + 2);
            $cells = array_map('trim', str_getcsv($line, ';', '"', ''));

            if (count($cells) !== count($header)) {
                throw new InvalidArgumentException("{$where}: falsche Spaltenzahl.");
            }

            $row = array_combine($header, $cells);
            $matchday = (int) $row['Spieltag'];
            $name = $row['Name'];

            if (!ctype_digit($row['Spieltag']) || $matchday < 1 || $name === '' || $row['Heim'] === '' || $row['Gast'] === '') {
                throw new InvalidArgumentException("{$where}: Spieltag, Heim, Gast oder Name fehlt.");
            }

            $column = "{$row['Heim']} - {$row['Gast']}";
            $blocks[$matchday] ??= ['columns' => [], 'rows' => []];
            $i = array_search($column, $blocks[$matchday]['columns'], true);

            if ($i === false) {
                $i = count($blocks[$matchday]['columns']);
                $blocks[$matchday]['columns'][] = $column;
            }

            $key = mb_strtolower($name);
            $blocks[$matchday]['rows'][$key] ??= ['name' => $name, 'tipper_id' => $row['TipperID'], 'tips' => []];

            [$home, $away] = [$row['Tipp Heim'], $row['Tipp Gast']];

            if (in_array($home, ['', '-'], true) && in_array($away, ['', '-'], true)) {
                continue;
            }

            if (!preg_match('/^\d{1,2}$/', $home) || !preg_match('/^\d{1,2}$/', $away)) {
                throw new InvalidArgumentException("{$where}: \"{$home}:{$away}\" ist kein Ergebnis.");
            }

            if (isset($blocks[$matchday]['rows'][$key]['tips'][$i])) {
                throw new InvalidArgumentException("{$where}: doppelter Tipp von {$name} für {$column}.");
            }

            $blocks[$matchday]['rows'][$key]['tips'][$i] = [(int) $home, (int) $away];
        }

        if (!$blocks) {
            throw new InvalidArgumentException('Die Datei enthält keine Tipps.');
        }

        ksort($blocks);

        return array_map(
            fn ($b) => ['columns' => $b['columns'], 'rows' => array_values($b['rows'])],
            $blocks,
        );
    }

    /** @return array{columns: array<int, string>, rows: array<int, array>} */
    public function parse(string $csv): array
    {
        if (!mb_check_encoding($csv, 'UTF-8')) {
            $csv = mb_convert_encoding($csv, 'UTF-8', 'Windows-1252');
        }

        if (trim($csv) === '') {
            throw new InvalidArgumentException('Keine Daten.');
        }

        $lines = preg_split('/\R/', trim(preg_replace('/^\xEF\xBB\xBF/', '', $csv)));
        $header = str_getcsv(array_shift($lines), ';', '"', '');

        if (count($header) < 3 || trim($header[0]) !== 'Name') {
            throw new InvalidArgumentException('Erwartet: "Name";"TipperID";"Heim - Gast";…');
        }

        $columns = array_slice($header, 2);
        $rows = [];
        $seen = [];

        foreach ($lines as $number => $line) {
            if (trim($line, "; \t\"") === '') {
                continue;
            }

            $cells = str_getcsv($line, ';', '"', '');
            $name = trim($cells[0]);
            $where = 'Datenzeile '.($number + 1);

            if ($name === '' || count($cells) !== count($header)) {
                throw new InvalidArgumentException("{$where}: Name fehlt oder falsche Spaltenzahl.");
            }

            if (isset($seen[mb_strtolower($name)])) {
                throw new InvalidArgumentException("{$where}: {$name} kommt doppelt vor.");
            }

            $seen[mb_strtolower($name)] = true;
            $tips = [];

            foreach (array_slice($cells, 2) as $i => $cell) {
                $cell = trim($cell);

                if ($cell === '' || $cell === '-' || $cell === '-:-') {
                    continue;
                }

                if (!preg_match('/^(\d{1,2}):(\d{1,2})$/', $cell, $m)) {
                    throw new InvalidArgumentException("{$where}: \"{$cell}\" ist kein Ergebnis.");
                }

                $tips[$i] = [(int) $m[1], (int) $m[2]];
            }

            $rows[] = ['name' => $name, 'tipper_id' => trim($cells[1]), 'tips' => $tips];
        }

        return ['columns' => $columns, 'rows' => $rows];
    }

    /**
     * Assigns every column to a fixture by its two team codes.
     *
     * @param array<string, int|string> $manual code => team id, for codes the database does not know
     * @return array{maps: array<int, array<int, int>>, unknown: array<int, string>, problems: array<int, string>}
     */
    public function resolve(array $blocks, int $season, array $manual = []): array
    {
        $fixtures = Fixture::where('season', $season)->with(['homeTeam', 'awayTeam'])->get();
        $codes = [];

        foreach ($fixtures as $f) {
            foreach ([$f->homeTeam, $f->awayTeam] as $team) {
                if ($team->tla) {
                    $codes[mb_strtoupper($team->tla)] = $team->id;
                }
            }
        }

        foreach ($manual as $code => $teamId) {
            if ($teamId) {
                $codes[$code] = (int) $teamId;
            }
        }

        $maps = $unknown = $problems = [];

        foreach ($blocks as $matchday => $data) {
            foreach ($data['columns'] as $i => $column) {
                $pair = array_map(
                    fn ($c) => mb_strtoupper(trim($c)),
                    explode('-', $column),
                );

                if (count($pair) !== 2) {
                    $problems[] = "Spieltag {$matchday}: Spalte \"{$column}\" ist nicht \"Heim - Gast\".";
                    continue;
                }

                foreach ($pair as $code) {
                    if (!isset($codes[$code]) || isset($manual[$code])) {
                        $unknown[$code] = $code;
                    }
                }

                if (!isset($codes[$pair[0]], $codes[$pair[1]])) {
                    continue;
                }

                $fixture = $fixtures->first(fn ($f) => (int) $f->matchday === $matchday
                    && $f->home_team_id == $codes[$pair[0]]
                    && $f->away_team_id == $codes[$pair[1]]);

                if (!$fixture || in_array($fixture->id, $maps[$matchday] ?? [], true)) {
                    $problems[] = "Spieltag {$matchday}: Spiel \"{$column}\" nicht gefunden oder doppelt.";
                    continue;
                }

                $maps[$matchday][$i] = $fixture->id;
            }
        }

        return ['maps' => $maps, 'unknown' => array_values($unknown), 'problems' => $problems];
    }

    /**
     * All matchdays or none.
     *
     * @return array{changed: int, new_users: int}
     */
    public function importAll(User $admin, array $blocks, int $season, array $manual = []): array
    {
        $resolved = $this->resolve($blocks, $season, $manual);
        $complete = count($resolved['maps'], COUNT_RECURSIVE) - count($resolved['maps'])
            === array_sum(array_map(fn ($b) => count($b['columns']), $blocks));

        if ($resolved['problems'] || !$complete) {
            throw new InvalidArgumentException($resolved['problems'][0] ?? 'Bitte alle unbekannten Kürzel zuordnen.');
        }

        return DB::transaction(function () use ($admin, $blocks, $season, $resolved) {
            $total = ['changed' => 0, 'new_users' => 0];

            foreach ($blocks as $matchday => $data) {
                $result = $this->import($admin, $data, $season, $matchday, $resolved['maps'][$matchday]);
                $total['changed'] += $result['changed'];
                $total['new_users'] += $result['new_users'];
            }

            return $total;
        });
    }

    /** Case-insensitive, also for umlauts. */
    public function findUser(string $name): ?User
    {
        $matches = User::all()->filter(fn ($u) => mb_strtolower(trim($u->name)) === mb_strtolower($name));

        if ($matches->count() > 1) {
            throw new InvalidArgumentException("Mehrere Nutzer heißen {$name}. Bitte erst eindeutig benennen.");
        }

        return $matches->first();
    }

    /** @return array{0: User, 1: int} the user and 1 if newly created */
    private function findOrCreateUser(string $name, string $tipperId = ''): array
    {
        if ($user = $this->findUser($name)) {
            return [$user, 0];
        }

        // Placeholder address until an admin enters the real one.
        $key = preg_match('/^\d+$/', $tipperId) ? $tipperId : Str::lower(Str::random(10));

        if (User::where('email', "tipper-{$key}@import.invalid")->exists()) {
            $key .= '-'.Str::lower(Str::random(6));
        }

        return [User::create([
            'name' => $name,
            'email' => "tipper-{$key}@import.invalid",
            'password' => Str::random(40),
            'approved' => true,
        ]), 1];
    }

    /**
     * Sondertipp grid: "Verein:;Platz;<name>;…", one row per club.
     * The "Platz" column is ignored.
     *
     * @return array{clubs: array<int, string>, tips: array<string, array<int, int>>} tips[name][club row] = place
     */
    public function parseTable(string $csv): array
    {
        if (!mb_check_encoding($csv, 'UTF-8')) {
            $csv = mb_convert_encoding($csv, 'UTF-8', 'Windows-1252');
        }

        $lines = preg_split('/\R/', preg_replace('/^\xEF\xBB\xBF/', '', $csv));
        $header = array_map('trim', str_getcsv(array_shift($lines), ';', '"', ''));

        if (!str_starts_with($header[0] ?? '', 'Verein') || ($header[1] ?? '') !== 'Platz') {
            throw new InvalidArgumentException('Erwartet: Verein;Platz;Name;Name;…');
        }

        $names = array_filter(array_slice($header, 2, null, true), fn ($n) => $n !== '');

        if (count(array_unique(array_map('mb_strtolower', $names))) !== count($names)) {
            throw new InvalidArgumentException('Ein Name kommt doppelt vor.');
        }

        $clubs = [];
        $columns = [];

        foreach ($lines as $line) {
            $cells = array_map('trim', str_getcsv($line, ';', '"', ''));

            if (($cells[0] ?? '') === '') {
                continue;
            }

            foreach ($names as $i => $name) {
                $columns[$name][count($clubs)] = $cells[$i] ?? '';
            }

            $clubs[] = $cells[0];
        }

        $tips = [];

        foreach ($columns as $name => $places) {
            if (implode('', $places) === '') {
                continue;
            }

            $sorted = $places;
            sort($sorted, SORT_NUMERIC);

            if ($sorted !== array_map('strval', range(1, count($clubs)))) {
                throw new InvalidArgumentException("{$name}: jeder Platz von 1 bis ".count($clubs).' muss genau einmal vorkommen.');
            }

            $tips[$name] = array_map('intval', $places);
        }

        if (!$tips) {
            throw new InvalidArgumentException('Die Datei enthält keine Sondertipps.');
        }

        return ['clubs' => $clubs, 'tips' => $tips];
    }

    /** Best guess by shared words; unclear clubs stay empty. */
    public function guessTeams(array $clubs, iterable $teams): array
    {
        $words = fn (string $s) => array_diff(
            preg_split('/[^\p{L}]+/u', mb_strtolower($s), -1, PREG_SPLIT_NO_EMPTY),
            ['fc', 'sc', 'sv'],
        );

        return array_map(function (string $club) use ($teams, $words) {
            $best = '';
            $bestScore = 0;

            foreach ($teams as $team) {
                $shared = array_intersect($words($club), array_unique($words("{$team->name} {$team->short_name}")));
                $score = mb_strlen(implode('', array_unique($shared)));

                if ($score > $bestScore) {
                    [$best, $bestScore] = [$team->id, $score];
                } elseif ($score === $bestScore) {
                    $best = '';
                }
            }

            return $best;
        }, $clubs);
    }

    /**
     * @param array<int, int|string> $map club row => team id
     * @return array{changed: int, new_users: int}
     */
    public function importTable(User $admin, array $data, int $season, array $map): array
    {
        $seasonTeams = Fixture::where('season', $season)->get()
            ->flatMap(fn ($f) => [$f->home_team_id, $f->away_team_id])
            ->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();

        ksort($map);
        $ids = array_map('intval', $map);
        $sorted = array_values($ids);
        sort($sorted);

        if (count($ids) !== count($data['clubs']) || $sorted !== $seasonTeams) {
            throw new InvalidArgumentException('Jedem Verein muss genau ein eigenes Team dieser Saison zugeordnet sein.');
        }

        return DB::transaction(function () use ($admin, $data, $season, $ids) {
            $amounts = $this->settlements->amounts($season);
            $names = Team::pluck('short_name', 'id');
            $list = fn (array $teamIds) => collect($teamIds)->values()
                ->map(fn ($id, $i) => ($i + 1).'. '.$names[$id])->implode(', ');
            $changes = [];
            $newUsers = 0;

            foreach ($data['tips'] as $name => $places) {
                [$user, $created] = $this->findOrCreateUser((string) $name);
                $newUsers += $created;
                UserSeason::firstOrCreate(['user_id' => $user->id, 'season' => $season]);

                asort($places);
                $new = array_map(fn ($row) => $ids[$row], array_keys($places));
                $table = TablePrediction::firstOrCreate(['user_id' => $user->id, 'season' => $season]);
                $old = $table->positions()->orderBy('position')->pluck('team_id')->map(fn ($id) => (int) $id)->all();

                if ($old === $new) {
                    continue;
                }

                $table->positions()->delete();

                foreach ($new as $i => $teamId) {
                    $table->positions()->create(['team_id' => $teamId, 'position' => $i + 1]);
                }

                $changes[] = [
                    'item' => "Sondertipp ({$user->name})",
                    'before' => $old ? $list($old) : null,
                    'after' => $list($new),
                ];
            }

            if ($changes) {
                $this->settlements->special($season);
                $this->changes->log($admin, $season, 'CSV-Import Sondertipp: '.count($changes).' Änderungen', [
                    'changes' => $changes,
                    'payouts' => $this->settlements->diff($amounts, $this->settlements->amounts($season)),
                ]);
            }

            return ['changed' => count($changes), 'new_users' => $newUsers];
        });
    }

    /**
     * @param array<int, int> $map CSV column index => fixture id
     * @return array{changed: int, new_users: int}
     */
    public function import(User $admin, array $data, int $season, int $matchday, array $map): array
    {
        $fixtures = Fixture::where('season', $season)->where('matchday', $matchday)->get()->keyBy('id');
        $ids = array_map('intval', $map);

        if (count($ids) !== count($data['columns'])
            || count(array_unique($ids)) !== count($ids)
            || array_diff($ids, $fixtures->keys()->all())) {
            throw new InvalidArgumentException('Jeder Spalte muss genau ein eigenes Spiel zugeordnet sein.');
        }

        return DB::transaction(function () use ($admin, $data, $season, $matchday, $ids, $fixtures) {
            $amounts = $this->settlements->amounts($season);
            $changes = [];
            $newUsers = 0;

            foreach ($data['rows'] as $row) {
                [$user, $created] = $this->findOrCreateUser($row['name'], $row['tipper_id']);
                $newUsers += $created;

                UserSeason::firstOrCreate(['user_id' => $user->id, 'season' => $season]);

                foreach ($row['tips'] as $i => [$home, $away]) {
                    $fixture = $fixtures[$ids[$i]];
                    $prediction = Prediction::firstOrNew(['user_id' => $user->id, 'fixture_id' => $fixture->id]);
                    $old = $prediction->exists ? "{$prediction->home_score}:{$prediction->away_score}" : null;
                    $oldPoints = $prediction->points;
                    $points = $fixture->home_score !== null && $fixture->away_score !== null
                        ? $this->scoring->calculate($home, $away, $fixture->home_score, $fixture->away_score)
                        : 0;

                    $prediction->fill(['home_score' => $home, 'away_score' => $away, 'points' => $points])->save();

                    if ($old !== "{$home}:{$away}") {
                        $changes[] = [
                            'item' => "Spieltag {$matchday}, {$data['columns'][$i]} ({$user->name})",
                            'before' => $old,
                            'after' => "{$home}:{$away}",
                            'points_before' => $oldPoints,
                            'points_after' => $points,
                        ];
                    }
                }
            }

            if ($changes) {
                $this->settlements->matchday($season, $matchday);
                $this->changes->log($admin, $season, "CSV-Import Spieltag {$matchday}: ".count($changes).' Änderungen', [
                    'changes' => $changes,
                    'payouts' => $this->settlements->diff($amounts, $this->settlements->amounts($season)),
                ]);
            }

            return ['changed' => count($changes), 'new_users' => $newUsers];
        });
    }
}
