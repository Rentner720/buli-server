<?php

use App\Models\ChangeLog;
use App\Models\Fixture;
use App\Models\Prediction;
use App\Models\Setting;
use App\Models\TablePrediction;
use App\Models\User;
use App\Services\AccountLinkService;
use App\Services\CsvPredictionImportService;
use App\Services\RetroactiveChangeService;
use App\Services\SeasonTransferService;
use App\Livewire\Concerns\ManagesProxies;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use ManagesProxies;

    use WithFileUploads;

    public string $tab = 'requests';

    public int $season = 2026;

    public int $matchday = 1;

    public ?int $editUserId = null;

    public ?int $editFixtureId = null;

    public string $home = '';

    public string $away = '';

    public ?int $tableUserId = null;

    public array $teamOrder = [];

    public $file = null;

    public ?string $message = null;

    public $csv = null;

    public int $csvMatchday = 1;

    public array $csvCodes = [];

    public array $csvUnknown = [];

    public array $csvProblems = [];

    public array $csvMatchdays = [];

    public array $csvNames = [];

    /** pending user id => imported account id */
    public array $links = [];

    public bool $hideTablePrediction = false;

    public bool $hidePayoutTable = false;

    public ?string $userTableHiddenFrom = '';

    public bool $userTableReleased = false;

    public $tableCsv = null;

    public array $tableClubs = [];

    public array $tableMap = [];

    public array $tableNames = [];

    /** Runs on every request, so each action is protected. */
    public function boot(): void
    {
        abort_unless(auth()->user()?->can('admin'), 403);
    }

    public function mount(): void
    {
        $this->season = Fixture::currentSeason();
        $this->matchday = $this->latestMatchday();
        $this->hideTablePrediction = (bool) Setting::get(Setting::HIDE_TABLE_PREDICTION);
        $this->hidePayoutTable = (bool) Setting::get(Setting::HIDE_PAYOUT_TABLE);
        $this->userTableHiddenFrom = (string) Setting::get(Setting::USER_TABLE_HIDDEN_FROM);
        $this->userTableReleased = (int) Setting::get(Setting::USER_TABLE_RELEASED_SEASON) === Fixture::currentSeason();
    }

    public function updatedUserTableReleased(): void
    {
        Setting::put(
            Setting::USER_TABLE_RELEASED_SEASON,
            $this->userTableReleased ? (string) Fixture::currentSeason() : null,
        );
        $this->message = 'Einstellung gespeichert.';
    }

    public function updatedHideTablePrediction(): void
    {
        Setting::put(Setting::HIDE_TABLE_PREDICTION, $this->hideTablePrediction ? '1' : null);
        $this->message = 'Einstellung gespeichert.';
    }

    public function updatedHidePayoutTable(): void
    {
        Setting::put(Setting::HIDE_PAYOUT_TABLE, $this->hidePayoutTable ? '1' : null);
        $this->message = 'Einstellung gespeichert.';
    }

    public function updatedUserTableHiddenFrom(): void
    {
        $this->validate(
            ['userTableHiddenFrom' => 'nullable|integer|between:1,34'],
            ['*' => 'Bitte einen Spieltag von 1 bis 34 wählen.'],
        );

        Setting::put(Setting::USER_TABLE_HIDDEN_FROM, $this->userTableHiddenFrom ?: null);
        $this->message = 'Einstellung gespeichert.';
    }

    public function updatedCsv(): void
    {
        $this->reset('csvCodes', 'message');

        if (preg_match('/(\d+)/', (string) $this->csv?->getClientOriginalName(), $m)) {
            $this->csvMatchday = (int) $m[1];
        }

        $this->previewCsv();
    }

    public function updatedCsvCodes(): void
    {
        $this->previewCsv();
    }

    private function csvBlocks(): array
    {
        $this->validate(['csv' => 'required|file|max:1024']);

        return app(CsvPredictionImportService::class)->parseFile($this->csv->get(), $this->csvMatchday);
    }

    private function previewCsv(): void
    {
        $this->reset('csvUnknown', 'csvProblems', 'csvMatchdays', 'csvNames');
        $this->resetValidation();

        if (!$this->csv) {
            return;
        }

        try {
            $service = app(CsvPredictionImportService::class);
            $blocks = $this->csvBlocks();
            $resolved = $service->resolve($blocks, $this->season, $this->csvCodes);
            $this->csvUnknown = $resolved['unknown'];
            $this->csvProblems = $resolved['problems'];
            $this->csvMatchdays = array_keys($blocks);
            $this->csvNames = collect($blocks)
                ->flatMap(fn ($block) => array_column($block['rows'], 'name'))
                ->unique(fn ($name) => mb_strtolower($name))
                ->map(fn ($name) => ['name' => $name, 'new' => $service->findUser($name) === null])
                ->values()
                ->all();
        } catch (\InvalidArgumentException $e) {
            $this->addError('csv', $e->getMessage());
        }
    }

    public function importCsv(): void
    {
        try {
            $result = app(CsvPredictionImportService::class)->importAll(
                auth()->user(), $this->csvBlocks(), $this->season, $this->csvCodes,
            );
        } catch (\InvalidArgumentException $e) {
            $this->addError('csv', $e->getMessage());

            return;
        }

        $this->reset('csv', 'csvCodes', 'csvUnknown', 'csvProblems', 'csvMatchdays', 'csvNames');
        $this->message = "{$result['changed']} Tipps importiert oder geändert, {$result['new_users']} Nutzer neu angelegt.";
    }

    public function updatedTableCsv(): void
    {
        $this->reset('message');

        // e.g. Sondertipp_2026_2027.csv
        if (preg_match('/(20\d{2})/', (string) $this->tableCsv?->getClientOriginalName(), $m)
            && $this->seasons->contains((int) $m[1])) {
            $this->season = (int) $m[1];
            $this->matchday = $this->latestMatchday();
            $this->previewCsv();
        }

        $this->previewTableCsv();
    }

    private function tableData(): array
    {
        $this->validate(['tableCsv' => 'required|file|max:1024']);

        return app(CsvPredictionImportService::class)->parseTable($this->tableCsv->get());
    }

    private function previewTableCsv(): void
    {
        $this->reset('tableClubs', 'tableMap', 'tableNames');
        $this->resetValidation('tableCsv');

        if (!$this->tableCsv) {
            return;
        }

        try {
            $service = app(CsvPredictionImportService::class);
            $data = $this->tableData();
            $this->tableClubs = $data['clubs'];
            $this->tableMap = $service->guessTeams($data['clubs'], $this->teams);
            $this->tableNames = array_map(
                fn ($name) => ['name' => (string) $name, 'new' => $service->findUser((string) $name) === null],
                array_keys($data['tips']),
            );
        } catch (\InvalidArgumentException $e) {
            $this->addError('tableCsv', $e->getMessage());
        }
    }

    public function importTableCsv(): void
    {
        try {
            $result = app(CsvPredictionImportService::class)->importTable(
                auth()->user(), $this->tableData(), $this->season, $this->tableMap,
            );
        } catch (\InvalidArgumentException $e) {
            $this->addError('tableCsv', $e->getMessage());

            return;
        }

        $this->reset('tableCsv', 'tableClubs', 'tableMap', 'tableNames');
        $this->message = "{$result['changed']} Sondertipps importiert oder geändert, {$result['new_users']} Nutzer neu angelegt.";
    }

    /** Imported accounts that have no email address yet. */
    public function getPlaceholdersProperty()
    {
        return User::where('email', 'like', '%'.AccountLinkService::PLACEHOLDER_DOMAIN)->orderBy('name')->get();
    }

    private function latestMatchday(): int
    {
        return (int) (Fixture::where('season', $this->season)
            ->where('kickoff_at', '<', now())
            ->orderByDesc('kickoff_at')
            ->value('matchday') ?? 1);
    }

    public function updatedSeason(): void
    {
        $this->matchday = $this->latestMatchday();
        $this->reset('editUserId', 'editFixtureId', 'tableUserId', 'teamOrder', 'message');
        $this->previewCsv();
        $this->previewTableCsv();
    }

    public function updatedMatchday(): void
    {
        $this->reset('editUserId', 'editFixtureId', 'message');
    }

    public function updatedTab(): void
    {
        $this->reset('message');
    }

    public function getPendingProperty()
    {
        return User::where('approved', false)->orderBy('created_at')->get();
    }

    public function approve(int $userId): void
    {
        $this->resetValidation();
        $accountId = (int) ($this->links[$userId] ?? 0);

        if ($accountId) {
            try {
                $user = app(AccountLinkService::class)->link($userId, $accountId);
            } catch (\InvalidArgumentException $e) {
                $this->addError("links.{$userId}", $e->getMessage());

                return;
            }

            $this->message = "Anfrage mit dem Konto {$user->name} verknüpft und freigeschaltet.";
        } else {
            $user = User::findOrFail($userId);
            $user->update(['approved' => true]);
            $this->message = "{$user->name} wurde freigeschaltet.";
        }

        unset($this->links[$userId]);
    }

    public function getSeasonsProperty()
    {
        return Fixture::select('season')->distinct()->orderByDesc('season')->pluck('season');
    }

    public function getMatchdaysProperty()
    {
        return Fixture::where('season', $this->season)->orderBy('matchday')->pluck('matchday')->unique();
    }

    /** Open matches stay hidden, also from admins. */
    public function getFixturesProperty()
    {
        return Fixture::where('season', $this->season)
            ->where('matchday', $this->matchday)
            ->where('kickoff_at', '<=', now())
            ->with(['homeTeam', 'awayTeam'])
            ->orderBy('kickoff_at')
            ->get();
    }

    public function getUsersProperty()
    {
        return User::where('approved', true)
            ->with(['predictions' => fn ($q) => $q->whereIn('fixture_id', $this->fixtures->pluck('id'))])
            ->orderBy('name')
            ->get();
    }

    public function edit(int $userId, int $fixtureId): void
    {
        $prediction = Prediction::where('user_id', $userId)->where('fixture_id', $fixtureId)->first();

        $this->editUserId = $userId;
        $this->editFixtureId = $fixtureId;
        $this->home = (string) $prediction?->home_score;
        $this->away = (string) $prediction?->away_score;
        $this->resetValidation();
        $this->message = null;
    }

    public function savePrediction(): void
    {
        $this->validate(
            [
                'home' => 'nullable|required_with:away|integer|between:0,99',
                'away' => 'nullable|required_with:home|integer|between:0,99',
            ],
            ['*' => 'Bitte beide Felder mit 0–99 ausfüllen oder beide leeren.'],
        );

        app(RetroactiveChangeService::class)->prediction(
            auth()->user(),
            User::findOrFail($this->editUserId),
            Fixture::with(['homeTeam', 'awayTeam'])->findOrFail($this->editFixtureId),
            $this->home === '' ? null : (int) $this->home,
            $this->away === '' ? null : (int) $this->away,
        );

        $this->reset('editUserId', 'editFixtureId');
        $this->message = 'Tipp gespeichert, Punkte und Auszahlungen aktualisiert.';
    }

    /** Same deadline as the Sondertipp page: first kickoff of matchday 5. */
    public function getTableClosedProperty(): bool
    {
        $deadline = Fixture::where('season', $this->season)->where('matchday', 5)->orderBy('kickoff_at')->first();

        return $deadline !== null && $deadline->kickoff_at->isPast();
    }

    public function getTeamsProperty()
    {
        return Fixture::where('season', $this->season)
            ->with(['homeTeam', 'awayTeam'])
            ->get()
            ->flatMap(fn ($f) => [$f->homeTeam, $f->awayTeam])
            ->unique('id')
            ->sortBy('name')
            ->keyBy('id');
    }

    public function updatedTableUserId(): void
    {
        $saved = TablePrediction::where('user_id', $this->tableUserId)
            ->where('season', $this->season)
            ->first()
            ?->positions()->orderBy('position')->pluck('team_id')->all();

        $this->teamOrder = $this->tableUserId ? ($saved ?: $this->teams->keys()->all()) : [];
        $this->message = null;
    }

    public function move(int $index, int $step): void
    {
        $target = $index + $step;

        if (isset($this->teamOrder[$index], $this->teamOrder[$target])) {
            [$this->teamOrder[$index], $this->teamOrder[$target]] = [$this->teamOrder[$target], $this->teamOrder[$index]];
        }
    }

    public function saveTable(): void
    {
        $order = array_map('intval', $this->teamOrder);

        abort_unless(
            $this->tableClosed
                && collect($order)->sort()->values()->all() === $this->teams->keys()->sort()->values()->all(),
            422,
        );

        app(RetroactiveChangeService::class)->tablePrediction(
            auth()->user(), User::findOrFail($this->tableUserId), $this->season, $order,
        );

        $this->message = 'Sondertipp gespeichert.';
    }

    public function export()
    {
        $data = app(SeasonTransferService::class)->export($this->season);

        return response()->streamDownload(
            fn () => print(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)),
            "bulitipprunde-{$this->season}.json",
        );
    }

    public function import(): void
    {
        $this->validate(['file' => 'required|file|max:10240']);

        $data = json_decode($this->file->get(), true);

        if (!is_array($data)) {
            $this->addError('file', 'Die Datei ist kein gültiges JSON.');

            return;
        }

        try {
            $result = app(SeasonTransferService::class)->import(auth()->user(), $data);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->addError('file', 'Ungültige Datei: '.$e->getMessage());

            return;
        } catch (\Throwable $e) {
            report($e);
            $this->addError('file', 'Import abgebrochen, nichts wurde geändert. Details stehen im Log.');

            return;
        }

        $this->reset('file');
        $this->message = "Saison {$result['season']} importiert: {$result['changed']} Änderungen, {$result['new_users']} neue Nutzer.";
    }

    public function getLogsProperty()
    {
        return ChangeLog::where('type', $this->logType)->latest('id')->limit(200)->get();
    }

    public function euros(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.').' €';
    }
};
?>

@php
    $button = 'rounded-lg border border-bundesliga/40 bg-bundesliga/10 px-4 py-2.5 text-sm font-bold text-bundesliga transition hover:bg-bundesliga/20 focus:outline-none focus:ring-2 focus:ring-bundesliga disabled:opacity-40';
    $input = 'rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm focus:border-bundesliga focus:ring-2 focus:ring-bundesliga/30';
    $card = 'rounded-2xl border border-gray-300 bg-white p-4 shadow-sm sm:p-6';
@endphp

<div class="min-h-screen bg-gray-50 px-4 py-8 text-gray-900 sm:px-6 lg:px-8">
    <div class="mx-auto w-full max-w-[1600px] space-y-6">

        <div class="flex items-center justify-center gap-3">
            <img src="{{ asset('images/Bundesliga-logo.png') }}" alt="Bundesliga" class="h-10 w-auto">
            <div class="h-9 w-1 rounded-full bg-bundesliga"></div>
            <h1 class="text-3xl font-bold tracking-tight">Admin</h1>
        </div>

        <div class="flex flex-wrap justify-center gap-2">
            @foreach (['settings' => 'Einstellungen', 'requests' => 'Anfragen ('.$this->pending->count().')', 'proxy' => 'Vertretungen ('.$this->proxies->where('status', 'pending')->count().')', 'predictions' => 'Tipps ändern', 'table' => 'Sondertipps', 'transfer' => 'Import / Export', 'log' => 'Protokoll'] as $key => $label)
                <button wire:click="$set('tab', '{{ $key }}')" class="{{ $button }} {{ $tab === $key ? 'ring-2 ring-bundesliga' : '' }}">{{ $label }}</button>
            @endforeach
        </div>

        @if ($message)
            <p role="status" class="rounded-xl border border-green-300 bg-green-50 px-4 py-3 text-center text-sm font-semibold text-green-800">{{ $message }}</p>
        @endif

        @if (in_array($tab, ['predictions', 'table', 'transfer']))
            <div class="flex flex-wrap justify-center gap-2">
                <select wire:model.live="season" class="{{ $input }}" aria-label="Saison">
                    @foreach ($this->seasons as $s)
                        <option value="{{ $s }}">Saison {{ $s }}/{{ substr($s + 1, -2) }}</option>
                    @endforeach
                </select>
                @if ($tab === 'predictions')
                    <select wire:model.live="matchday" class="{{ $input }}" aria-label="Spieltag">
                        @foreach ($this->matchdays as $m)
                            <option value="{{ $m }}">Spieltag {{ $m }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
        @endif

        @if ($tab === 'settings')
            <div class="{{ $card }} mx-auto max-w-xl space-y-4">
                <label class="flex items-center gap-3 font-semibold">
                    <input type="checkbox" wire:model.live="hideTablePrediction" class="h-5 w-5 accent-bundesliga">
                    Sondertipp ausblenden
                </label>
                <label class="flex items-center gap-3 font-semibold">
                    <input type="checkbox" wire:model.live="hidePayoutTable" class="h-5 w-5 accent-bundesliga">
                    Zahlungstabelle ausblenden
                </label>
                <label class="block border-t border-gray-200 pt-4 font-semibold">
                    Nutzertabelle ausblenden ab
                    <select wire:model.live="userTableHiddenFrom" class="{{ $input }} mt-2 block w-full">
                        <option value="">Nie ausblenden</option>
                        @foreach (range(1, 34) as $m)
                            <option value="{{ $m }}">Spieltag {{ $m }}</option>
                        @endforeach
                    </select>
                </label>
                <p class="text-sm text-gray-600">Gilt ab dem ersten Anpfiff dieses Spieltags, bis die Tabelle hier wieder freigegeben wird. Admins sehen immer alles.</p>
                <label class="flex items-center gap-3 font-semibold">
                    <input type="checkbox" wire:model.live="userTableReleased" class="h-5 w-5 accent-bundesliga">
                    Nutzertabelle wieder anzeigen (Saison {{ \App\Models\Fixture::currentSeason() }}/{{ substr(\App\Models\Fixture::currentSeason() + 1, -2) }})
                </label>
            </div>

        @elseif ($tab === 'requests')
            <div class="{{ $card }} mx-auto max-w-3xl divide-y divide-gray-200">
                @forelse ($this->pending as $user)
                    <div wire:key="pending-{{ $user->id }}" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div>
                            <div class="font-bold">{{ $user->name }}</div>
                            <div class="text-sm text-gray-600">{{ $user->email }}, registriert am {{ $user->created_at?->timezone('Europe/Berlin')->format('d.m.Y H:i') }}</div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($this->placeholders->isNotEmpty())
                                <select wire:model.live="links.{{ $user->id }}" class="{{ $input }}" aria-label="Importiertes Konto für {{ $user->name }}">
                                    <option value="">Als neues Konto</option>
                                    @foreach ($this->placeholders as $account)
                                        <option value="{{ $account->id }}">
                                            Verknüpfen mit {{ $account->name }}{{ mb_strtolower($account->name) === mb_strtolower($user->name) ? ' (gleicher Name)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                            <button wire:key="approve-{{ $user->id }}-{{ $links[$user->id] ?? 'new' }}" wire:click="approve({{ $user->id }})" wire:confirm="{{ empty($links[$user->id]) ? $user->name.' als neues Konto freischalten?' : $user->name.' mit dem gewählten Konto verknüpfen? Das lässt sich nicht rückgängig machen.' }}" class="{{ $button }}">Freischalten</button>
                        </div>
                        @error('links.'.$user->id) <p class="w-full text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                @empty
                    <p class="text-center text-gray-600">Keine offenen Anfragen.</p>
                @endforelse
            </div>

        @elseif ($tab === 'proxy')
            @include('partials.admin-proxies')

        @elseif ($tab === 'predictions')
            @if ($editUserId && $editFixtureId)
                @php
                    $f = $this->fixtures->firstWhere('id', $editFixtureId);
                    $u = $this->users->firstWhere('id', $editUserId);
                @endphp
                <div class="{{ $card }} mx-auto max-w-xl text-center">
                    <p class="mb-3 font-bold">{{ $u?->name }}: {{ $f?->homeTeam->short_name }} gegen {{ $f?->awayTeam->short_name }}</p>
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        <input wire:model="home" inputmode="numeric" class="{{ $input }} w-16 text-center" aria-label="Tore Heim">
                        <span>:</span>
                        <input wire:model="away" inputmode="numeric" class="{{ $input }} w-16 text-center" aria-label="Tore Gast">
                        <button wire:click="savePrediction" wire:confirm="Tipp nachträglich ändern? Auszahlungen werden neu berechnet und die Änderung protokolliert." class="{{ $button }}">Speichern</button>
                        <button wire:click="$set('editUserId', null)" class="{{ $button }}">Abbrechen</button>
                    </div>
                    <p class="mt-2 text-xs text-gray-500">Beide Felder leeren, um den Tipp zu löschen.</p>
                    @error('home') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    @error('away') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @endif

            @if ($this->fixtures->isEmpty())
                <p class="{{ $card }} text-center text-gray-600">Für diesen Spieltag ist noch kein Spiel geschlossen.</p>
            @else
                <div class="overflow-x-auto rounded-2xl border border-gray-300 bg-white shadow-sm">
                    <table class="w-full min-w-max border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-gray-300 bg-gray-100">
                                <th class="sticky left-0 bg-gray-100 px-3 py-3 text-left">Nutzer</th>
                                @foreach ($this->fixtures as $fixture)
                                    <th class="px-2 py-3 text-center">
                                        {{ $fixture->homeTeam->tla ?? $fixture->homeTeam->short_name }}
                                        – {{ $fixture->awayTeam->tla ?? $fixture->awayTeam->short_name }}
                                        <div class="text-xs text-bundesliga">{{ $fixture->home_score ?? '–' }}:{{ $fixture->away_score ?? '–' }}</div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->users as $user)
                                <tr wire:key="row-{{ $user->id }}" class="border-b border-gray-200">
                                    <td class="sticky left-0 bg-white px-3 py-2 font-bold">{{ $user->name }}</td>
                                    @foreach ($this->fixtures as $fixture)
                                        @php $p = $user->predictions->firstWhere('fixture_id', $fixture->id); @endphp
                                        <td class="px-1 py-2 text-center">
                                            <button wire:click="edit({{ $user->id }}, {{ $fixture->id }})" class="min-w-14 rounded-lg px-2 py-1.5 font-extrabold hover:bg-bundesliga/10 focus:ring-2 focus:ring-bundesliga" aria-label="Tipp von {{ $user->name }} ändern">
                                                {{ $p ? $p->home_score.':'.$p->away_score : '—' }}
                                            </button>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

        @elseif ($tab === 'table')
            <div class="{{ $card }} mx-auto max-w-xl">
                @if (!$this->tableClosed)
                    <p class="text-center text-gray-600">Der Sondertipp ist noch offen und kann hier erst nach der Frist geändert werden.</p>
                @else
                    <select wire:model.live="tableUserId" class="{{ $input }} mb-4 w-full" aria-label="Nutzer">
                        <option value="">Nutzer wählen</option>
                        @foreach (\App\Models\User::where('approved', true)->orderBy('name')->get() as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                    @if ($teamOrder)
                        <ol class="mb-4 divide-y divide-gray-200">
                            @foreach ($teamOrder as $i => $teamId)
                                <li wire:key="team-{{ $teamId }}" class="flex items-center gap-3 py-1.5">
                                    <span class="w-6 text-right font-bold">{{ $i + 1 }}</span>
                                    <span class="flex-1">{{ $this->teams[$teamId]->short_name }}</span>
                                    <button wire:click="move({{ $i }}, -1)" @disabled($i === 0) class="{{ $button }}" aria-label="Nach oben">↑</button>
                                    <button wire:click="move({{ $i }}, 1)" @disabled($i === count($teamOrder) - 1) class="{{ $button }}" aria-label="Nach unten">↓</button>
                                </li>
                            @endforeach
                        </ol>
                        <button wire:click="saveTable" wire:confirm="Sondertipp nachträglich ändern? Die Änderung wird protokolliert." class="{{ $button }} w-full">Speichern</button>
                    @endif
                @endif
            </div>

        @elseif ($tab === 'transfer')
            <div class="{{ $card }} mx-auto max-w-xl space-y-3">
                <h2 class="font-bold">Sondertipps importieren (CSV)</h2>
                <input type="file" wire:model="tableCsv" accept=".csv" class="{{ $input }} w-full" aria-label="Sondertipp-Datei">
                @error('tableCsv') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                @if ($tableClubs)
                    @foreach ($tableClubs as $i => $club)
                        <div wire:key="club-{{ $season }}-{{ $i }}" class="flex items-center gap-2 text-sm">
                            <span class="w-44 font-bold">{{ $club }}</span>
                            <select wire:model="tableMap.{{ $i }}" class="{{ $input }} min-w-0 flex-1" aria-label="Team für {{ $club }}">
                                <option value="">Team wählen</option>
                                @foreach ($this->teams as $team)
                                    <option value="{{ $team->id }}">{{ $team->short_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                    <ul class="text-sm">
                        @foreach ($tableNames as $row)
                            <li>{{ $row['name'] }}: {{ $row['new'] ? 'wird neu angelegt' : 'vorhandener Nutzer' }}</li>
                        @endforeach
                    </ul>
                    <button wire:click="importTableCsv" wire:confirm="Sondertipps importieren? Vorhandene Sondertipps dieser Nutzer werden überschrieben." wire:loading.attr="disabled" class="{{ $button }} w-full">Sondertipps importieren</button>
                @endif
            </div>

            <div class="{{ $card }} mx-auto max-w-xl space-y-3">
                <h2 class="font-bold">Tipps importieren (CSV)</h2>
                <p class="text-sm text-gray-600">Eine Liste mit einem Tipp pro Zeile (Spieltag;Spiel;Heim;Gast;…) oder die Tabelle eines Spieltags.</p>
                <input type="file" wire:model="csv" accept=".csv" class="{{ $input }} w-full" aria-label="CSV-Datei">
                @error('csv') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                @if ($csv)
                    @if ($csvMatchdays)
                        <p class="text-sm font-bold">Spieltage in der Datei: {{ implode(', ', $csvMatchdays) }}</p>
                    @endif
                    @foreach ($csvUnknown as $code)
                        <div wire:key="code-{{ $code }}" class="flex items-center gap-2 text-sm">
                            <span class="w-28 font-bold">{{ $code }}</span>
                            <select wire:model.live="csvCodes.{{ $code }}" class="{{ $input }} flex-1" aria-label="Team für {{ $code }}">
                                <option value="">Team wählen</option>
                                @foreach ($this->teams as $team)
                                    <option value="{{ $team->id }}">{{ $team->short_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                    @foreach ($csvProblems as $problem)
                        <p class="text-sm text-red-600">{{ $problem }}</p>
                    @endforeach
                    <ul class="text-sm">
                        @foreach ($csvNames as $row)
                            <li>{{ $row['name'] }}: {{ $row['new'] ? 'wird neu angelegt' : 'vorhandener Nutzer' }}</li>
                        @endforeach
                    </ul>
                    @if ($csvMatchdays && !$csvProblems)
                        <button wire:click="importCsv" wire:confirm="Tipps importieren? Vorhandene Tipps dieser Nutzer werden überschrieben." wire:loading.attr="disabled" class="{{ $button }} w-full">Tipps importieren</button>
                    @endif
                @endif
            </div>

            <div class="{{ $card }} mx-auto max-w-xl space-y-5">
                <button wire:click="export" class="{{ $button }} w-full">Saison exportieren</button>
                <div class="space-y-3 border-t border-gray-200 pt-5">
                    <input type="file" wire:model="file" accept=".json" class="{{ $input }} w-full" aria-label="Exportdatei">
                    <p class="text-sm text-gray-600">Die Saison steht in der Datei. Einträge werden ergänzt oder überschrieben, nie gelöscht. Neue Nutzer müssen freigeschaltet werden und ihr Passwort zurücksetzen.</p>
                    @error('file') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    <button wire:click="import" wire:confirm="Saison jetzt importieren?" wire:loading.attr="disabled" @disabled(!$file) class="{{ $button }} w-full">Importieren</button>
                </div>
            </div>

        @else
            <div class="flex justify-center gap-2">
                @foreach (['admin' => 'Admin-Änderungen', 'proxy' => 'Vertretungen'] as $type => $name)
                    <button wire:click="$set('logType', '{{ $type }}')" class="{{ $button }} {{ $logType === $type ? 'ring-2 ring-bundesliga' : '' }}">{{ $name }}</button>
                @endforeach
            </div>
            <div class="{{ $card }} mx-auto max-w-4xl divide-y divide-gray-200">
                @forelse ($this->logs as $log)
                    <details wire:key="log-{{ $log->id }}" class="py-3">
                        <summary class="cursor-pointer">
                            <span class="font-bold">{{ $log->summary }}</span>
                            <span class="text-sm text-gray-600">({{ $log->created_at->timezone('Europe/Berlin')->format('d.m.Y H:i:s') }}, {{ $log->admin_name }}, Saison {{ $log->season }})</span>
                        </summary>
                        <ul class="mt-2 space-y-1 text-sm">
                            @foreach ($log->details['changes'] as $c)
                                <li>
                                    {{ $c['item'] }}: {{ $c['before'] ?? 'kein Eintrag' }} → {{ $c['after'] ?? 'gelöscht' }}
                                    @if (array_key_exists('points_after', $c))
                                        (Punkte {{ $c['points_before'] ?? '–' }} → {{ $c['points_after'] ?? '–' }})
                                    @endif
                                </li>
                            @endforeach
                            @forelse ($log->details['payouts'] as $p)
                                <li class="font-semibold">{{ $p['user'] }}, {{ $p['item'] }}: {{ $this->euros($p['before']) }} → {{ $this->euros($p['after']) }}</li>
                            @empty
                                @if ($logType === 'admin') <li class="text-gray-500">Keine Auszahlung geändert.</li> @endif
                            @endforelse
                        </ul>
                    </details>
                @empty
                    <p class="text-center text-gray-600">Noch keine nachträglichen Änderungen.</p>
                @endforelse
            </div>
        @endif
    </div>
</div>
