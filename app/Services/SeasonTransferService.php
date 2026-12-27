<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Prediction;
use App\Models\TablePrediction;
use App\Models\Team;
use App\Models\User;
use App\Models\UserSeason;
use App\Models\UserSettlement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SeasonTransferService
{
    public const FORMAT = 'bulitipprunde-season-1';

    public function __construct(
        private PredictionScoringService $scoring,
        private SettlementRecalculationService $settlements,
        private RetroactiveChangeService $changes,
    ) {
    }

    public function export(int $season): array
    {
        $fixtures = Fixture::where('season', $season)->with(['homeTeam', 'awayTeam'])->get();
        $predictions = Prediction::whereIn('fixture_id', $fixtures->pluck('id'))->with(['user', 'fixture'])->get();
        $tables = TablePrediction::where('season', $season)->with(['user', 'positions.team'])->get();
        $settlements = UserSettlement::where('season', $season)->with('user')->get();

        $userIds = collect([$predictions, $tables, $settlements, UserSeason::where('season', $season)->get()])
            ->flatMap(fn ($rows) => $rows->pluck('user_id'))
            ->unique();

        $teams = $fixtures->flatMap(fn ($f) => [$f->homeTeam, $f->awayTeam])->unique('id')->values();

        return [
            'format' => self::FORMAT,
            'season' => $season,
            'exported_at' => now()->toIso8601String(),
            'teams' => $teams->map->only(['external_id', 'name', 'short_name', 'tla', 'crest', 'league_winner', 'cup_winner'])->all(),
            'users' => User::whereIn('id', $userIds)->get()->map->only(['email', 'name', 'winner'])->all(),
            'fixtures' => $fixtures->map(fn ($f) => [
                'external_id' => (string) $f->external_id,
                'matchday' => (int) $f->matchday,
                'home' => $f->homeTeam->external_id,
                'away' => $f->awayTeam->external_id,
                'kickoff_at' => $f->kickoff_at->toIso8601String(),
                'status' => $f->status,
                'home_score' => $f->home_score,
                'away_score' => $f->away_score,
            ])->all(),
            'predictions' => $predictions->map(fn ($p) => [
                'email' => $p->user->email,
                'fixture' => (string) $p->fixture->external_id,
                'home_score' => $p->home_score,
                'away_score' => $p->away_score,
            ])->all(),
            'table_predictions' => $tables->map(fn ($t) => [
                'email' => $t->user->email,
                'teams' => $t->positions->sortBy('position')->map(fn ($p) => $p->team->external_id)->values()->all(),
            ])->all(),
            'settlements' => $settlements->map(fn ($s) => [
                'email' => $s->user->email,
                'matchdays' => $s->matchdays,
                'special_prediction' => $s->special_prediction,
            ])->all(),
        ];
    }

    /**
     * Adds or updates, never deletes. Runs in one transaction.
     *
     * @return array{season: int, changed: int, new_users: int}
     */
    public function import(User $admin, array $data): array
    {
        Validator::make($data, [
            'format' => 'required|in:'.self::FORMAT,
            'season' => 'required|integer|between:2000,2100',
            'teams' => 'present|array',
            'teams.*.external_id' => 'required|integer',
            'teams.*.name' => 'required|string',
            'teams.*.short_name' => 'required|string',
            'users' => 'present|array',
            'users.*.email' => 'required|email',
            'users.*.name' => 'required|string',
            'fixtures' => 'required|array',
            'fixtures.*.external_id' => 'required',
            'fixtures.*.matchday' => 'required|integer|min:1',
            'fixtures.*.home' => 'required|integer',
            'fixtures.*.away' => 'required|integer',
            'fixtures.*.kickoff_at' => 'required|date',
            'fixtures.*.status' => 'required|string',
            'fixtures.*.home_score' => 'nullable|integer|between:0,99',
            'fixtures.*.away_score' => 'nullable|integer|between:0,99',
            'predictions' => 'present|array',
            'predictions.*.home_score' => 'required|integer|between:0,99',
            'predictions.*.away_score' => 'required|integer|between:0,99',
            'table_predictions' => 'present|array',
            'settlements' => 'present|array',
        ])->validate();

        return DB::transaction(function () use ($admin, $data) {
            $season = (int) $data['season'];
            $amounts = $this->settlements->amounts($season);
            $changes = [];
            $matchdays = [];
            $resultsChanged = false;
            $tableChanged = false;
            $newUsers = 0;

            $teams = [];
            foreach ($data['teams'] as $row) {
                $team = Team::firstOrCreate(
                    ['external_id' => $row['external_id']],
                    ['name' => $row['name'], 'short_name' => $row['short_name'], 'tla' => $row['tla'] ?? null, 'crest' => $row['crest'] ?? null],
                );
                $team->forceFill([
                    'league_winner' => $team->league_winner || !empty($row['league_winner']),
                    'cup_winner' => $team->cup_winner || !empty($row['cup_winner']),
                ])->save();
                $teams[$row['external_id']] = $team->id;
            }

            // Accounts are matched by email. New ones need approval and a password reset; never admin.
            $users = [];
            foreach ($data['users'] as $row) {
                $user = User::firstOrCreate(
                    ['email' => $row['email']],
                    ['name' => $row['name'], 'password' => Str::random(40), 'approved' => false, 'winner' => !empty($row['winner'])],
                );
                $newUsers += (int) $user->wasRecentlyCreated;
                $users[$row['email']] = $user;
                UserSeason::firstOrCreate(['user_id' => $user->id, 'season' => $season]);
            }

            $fixtures = [];
            foreach ($data['fixtures'] as $row) {
                $fixture = Fixture::firstOrNew(['external_id' => (string) $row['external_id']]);

                // An older backup must not undo a final result.
                if ($fixture->status !== 'FINISHED' || $row['status'] === 'FINISHED') {
                    $old = $fixture->exists ? "{$fixture->home_score}:{$fixture->away_score}" : null;
                    $fixture->fill([
                        'season' => $season,
                        'matchday' => $row['matchday'],
                        'home_team_id' => $teams[$row['home']],
                        'away_team_id' => $teams[$row['away']],
                        'kickoff_at' => Carbon::parse($row['kickoff_at'])->utc(),
                        'status' => $row['status'],
                        'home_score' => $row['home_score'] ?? null,
                        'away_score' => $row['away_score'] ?? null,
                    ]);

                    if ($old !== null && $old !== "{$fixture->home_score}:{$fixture->away_score}") {
                        $resultsChanged = true;
                        $matchdays[$row['matchday']] = true;
                        $changes[] = ['item' => "Ergebnis Spiel {$row['external_id']}", 'before' => $old, 'after' => "{$fixture->home_score}:{$fixture->away_score}"];
                    }

                    $fixture->save();
                }

                $fixtures[$fixture->external_id] = $fixture;
            }

            foreach ($data['predictions'] as $row) {
                $user = $users[$row['email']];
                $fixture = $fixtures[$row['fixture']];
                $prediction = Prediction::firstOrNew(['user_id' => $user->id, 'fixture_id' => $fixture->id]);
                $old = $prediction->exists ? "{$prediction->home_score}:{$prediction->away_score}" : null;
                $new = "{$row['home_score']}:{$row['away_score']}";

                if ($old !== $new) {
                    $matchdays[$fixture->matchday] = true;
                    $changes[] = ['item' => "Spieltag {$fixture->matchday}, Spiel {$fixture->external_id} ({$user->name})", 'before' => $old, 'after' => $new];
                }

                $prediction->fill(['home_score' => $row['home_score'], 'away_score' => $row['away_score']])->save();
            }

            // Points are always recomputed from the results, not taken from the file.
            foreach ($fixtures as $fixture) {
                if ($fixture->home_score === null || $fixture->away_score === null) {
                    continue;
                }

                foreach ($fixture->predictions()->get() as $p) {
                    $p->update(['points' => $this->scoring->calculate($p->home_score, $p->away_score, $fixture->home_score, $fixture->away_score)]);
                }
            }

            foreach ($data['table_predictions'] as $row) {
                $user = $users[$row['email']];
                $table = TablePrediction::firstOrCreate(['user_id' => $user->id, 'season' => $season]);
                $old = $table->positions()->orderBy('position')->pluck('team_id')->all();
                $new = array_map(fn ($id) => $teams[$id], $row['teams']);

                if ($old === $new) {
                    continue;
                }

                $tableChanged = true;
                $changes[] = ['item' => "Sondertipp ({$user->name})", 'before' => $old ? $this->teamNames($old) : null, 'after' => $this->teamNames($new)];
                $table->positions()->delete();

                foreach ($new as $i => $teamId) {
                    $table->positions()->create(['team_id' => $teamId, 'position' => $i + 1]);
                }
            }

            // What was settled here before the import gets recalculated...
            $recalculate = array_filter(array_keys($matchdays), fn ($m) => $this->settlements->isMatchdaySettled($season, $m));
            $recalculateSpecial = ($tableChanged || $resultsChanged) && $this->settlements->isSpecialSettled($season);

            // ...everything else is restored exactly as it was paid out according to the file.
            foreach ($data['settlements'] as $row) {
                $settlement = UserSettlement::firstOrCreate(
                    ['user_id' => $users[$row['email']]->id, 'season' => $season],
                    ['matchdays' => [], 'special_prediction' => null],
                );
                $settlement->update([
                    'matchdays' => ($settlement->matchdays ?? []) + ($row['matchdays'] ?? []),
                    'special_prediction' => $settlement->special_prediction ?? $row['special_prediction'] ?? null,
                ]);
            }

            foreach ($recalculate as $matchday) {
                $this->settlements->matchday($season, $matchday);
            }

            if ($recalculateSpecial) {
                $this->settlements->special($season);
            }

            // Settle complete matchdays that neither side had settled yet.
            foreach (collect($fixtures)->pluck('matchday')->unique() as $matchday) {
                if (!$this->settlements->isMatchdaySettled($season, (int) $matchday)) {
                    $this->settlements->matchday($season, (int) $matchday);
                }
            }

            $this->changes->log($admin, $season, "Import Saison {$season}: ".count($changes).' Änderungen', [
                'changes' => $changes,
                'payouts' => $this->settlements->diff($amounts, $this->settlements->amounts($season)),
            ]);

            return ['season' => $season, 'changed' => count($changes), 'new_users' => $newUsers];
        });
    }

    private function teamNames(array $ids): string
    {
        $names = Team::pluck('short_name', 'id');

        return collect($ids)->map(fn ($id, $i) => ($i + 1).'. '.$names[$id])->implode(', ');
    }
}
