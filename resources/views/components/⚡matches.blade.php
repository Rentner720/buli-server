<?php

use App\Models\Fixture;
use App\Models\Prediction;
use App\Models\UserSeason;
use App\Services\LeagueTableService;
use Illuminate\Support\Facades\Cache;
use App\Livewire\Concerns\ActsForUser;
use Livewire\Component;
use App\Services\FixtureImporter;

new class extends Component
{
    use ActsForUser;

    public int $matchday = 1;

    public array $predictions = [];

    public function mount(): void
    {
        $this->sanitizeActingFor();

        $this->matchday = $this->determineMatchday();

        $this->loadPredictions();

        $this->heartbeat();
    }

    public function markActive(): void
    {
        $user = auth()->user();

        if (!$user) {
            return;
        }

        Cache::put(
            'football-data-active-viewers',
            true,
            now()->addSeconds(90)
        );

        logger()->info('Football data active viewer heartbeat matches', [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'expires_at' => now()->addSeconds(90)->toDateTimeString(),
        ]);
    }

    public function heartbeat(): void
    {
        $this->markActive();

        app(FixtureImporter::class)->importIfDue();
    }

    private function determineMatchday(): int
    {
        $nextMatchday = Fixture::query()
            ->where('season', Fixture::currentSeason())
            ->where('kickoff_at', '>=', now())
            ->orderBy('kickoff_at')
            ->value('matchday');

        if ($nextMatchday !== null) {
            return (int) $nextMatchday;
        }

        return (int) (
            Fixture::query()
            ->where('season', Fixture::currentSeason())
                ->orderByDesc('matchday')
                ->value('matchday')
            ?? 1
        );
    }

    public function loadPredictions(): void
    {
        $this->predictions = [];

        $this->predictions = Prediction::query()
            ->where('user_id', $this->targetId())
            ->whereHas('fixture', function ($query) {
                $query->where('matchday', $this->matchday);
            })
            ->get()
            ->keyBy('fixture_id')
            ->map(fn ($prediction) => [
                'home' => $prediction->home_score,
                'away' => $prediction->away_score,
            ])
            ->toArray();
    }

    protected function actingForChanged(): void
    {
        $this->loadPredictions();
    }

    public function updatedMatchday(): void
    {
        $this->loadPredictions();
    }

    public function savePrediction(int $fixtureId): void
    {
        $prediction = $this->predictions[$fixtureId] ?? null;

        if (!$prediction) {
            return;
        }

        $homeScore = $prediction['home'] ?? '';
        $awayScore = $prediction['away'] ?? '';

        if (
            !preg_match('/^\d+$/', (string) $homeScore) ||
            !preg_match('/^\d+$/', (string) $awayScore)
        ) {
            return;
        }

        $fixture = Fixture::findOrFail($fixtureId);

        if ($fixture->kickoff_at->isPast()) {
            return;
        }

        UserSeason::firstOrCreate([
            'user_id' => $this->targetId(),
            'season' => $fixture->season,
        ]);

        $this->storePrediction($fixture, (int) $homeScore, (int) $awayScore);
    }

    public function saveAllPredictions(): void
    {
        $fixtures = $this->fixtures;

        foreach ($fixtures as $fixture) {
            if ($fixture->kickoff_at->isPast()) {
                continue;
            }

            $prediction = $this->predictions[$fixture->id] ?? null;

            if (!$prediction) {
                continue;
            }

            $homeScore = $prediction['home'] ?? '';
            $awayScore = $prediction['away'] ?? '';

            if (
                !preg_match('/^\d+$/', (string) $homeScore) ||
                !preg_match('/^\d+$/', (string) $awayScore)
            ) {
                continue;
            }

            UserSeason::firstOrCreate([
                'user_id' => $this->targetId(),
                'season' => $fixture->season,
            ]);

            $this->storePrediction($fixture, (int) $homeScore, (int) $awayScore);
        }

        $this->dispatch('predictions-saved');
    }

    public function nextMatchday(): void
    {
        if ($this->matchday < $this->maxMatchday) {
            $this->matchday++;

            $this->loadPredictions();
        }
    }

    public function previousMatchday(): void
    {
        if ($this->matchday > 1) {
            $this->matchday--;

            $this->loadPredictions();
        }
    }

    public function getMaxMatchdayProperty(): int
    {
        return (int) (Fixture::query()
            ->where('season', Fixture::currentSeason())->max('matchday') ?? 1);
    }

    public function getFixturesProperty()
    {
        return Fixture::query()
            ->where('season', Fixture::currentSeason())
            ->with(['homeTeam', 'awayTeam'])
            ->where('matchday', $this->matchday)
            ->orderBy('kickoff_at')
            ->get();
    }

    public function getLeagueDataProperty(): array
    {
        $fixtures = $this->fixtures;

        $season = $fixtures->first()?->season;

        if (!$season) {
            return [
                'standings' => collect(),
                'forms' => collect(),
            ];
        }

        $teamIds = $fixtures
            ->flatMap(fn ($fixture) => [
                $fixture->home_team_id,
                $fixture->away_team_id,
            ])
            ->unique()
            ->values();

        $service = app(LeagueTableService::class);

        return [
            'standings' => $service->currentSeason($season),
            'forms' => $service->lastFiveResultsForTeams($season, $teamIds),
        ];
    }

    public function teamPositionFromStandings($standings, int $teamId): ?int
    {
        $team = $standings->first(
            fn ($row) => $row['team']->id === $teamId
        );

        return $team['position'] ?? null;
    }

    public function teamFormFromResults($forms, int $teamId)
    {
        return $forms->get($teamId, collect());
    }

    public function getAvailableMatchdaysProperty()
    {
        return Fixture::query()
            ->where('season', Fixture::currentSeason())
            ->whereNotNull('matchday')
            ->orderBy('matchday')
            ->pluck('matchday')
            ->unique()
            ->values();
    }
};
?>


{{-- Browser-side heartbeat scheduler --}}
@script
<script>
    const heartbeatInterval = setInterval(() => {
        $wire.heartbeat();
    }, 60000);

    $wire.$el.addEventListener('livewire:navigate', () => {
        clearInterval(heartbeatInterval);
    }, { once: true });
</script>
@endscript


<div class="min-h-screen bg-gray-50 px-4 py-8 text-gray-900 sm:px-6 lg:px-8">

    <div class="mx-auto max-w-7xl">

        {{-- Page header --}}
        <div class="mb-8 text-center">

            <div class="mb-3 flex items-center justify-center gap-3">

                <img
                    src="{{ asset('images/Bundesliga-logo.png') }}"
                    alt="Bundesliga"
                    class="h-10 w-auto"
                >

                <div class="h-9 w-1 rounded-full bg-bundesliga"></div>

                <h1 class="text-3xl font-bold tracking-tight text-gray-900">
                    Spieltag {{ $matchday }}
                </h1>

            </div>

            <p class="text-base font-medium text-gray-600">
                Bundesliga
                {{ $this->fixtures->first()?->season ?? 2026 }}/{{ substr(($this->fixtures->first()?->season ?? 2026) + 1, -2) }}
            </p>

        </div>


        {{-- Main content --}}
        <div class="relative">

            <div class="mx-auto lg:w-[1100px] lg:pl-[150px]">

                <div class="grid items-start gap-6 lg:grid-cols-[800px_300px]">

                    {{-- LEFT: Matches --}}
                    <div class="min-w-0">

                        @include('partials.acting-for')
                        @include('partials.proxy-manage')

                        {{-- Matchday navigation --}}
                        <div class="mb-8 rounded-xl border border-gray-200 bg-gray-50 p-3 shadow-sm sm:p-4">

                            <div class="flex items-center justify-between gap-2 sm:gap-3">

                                <button
                                    wire:click="previousMatchday"
                                    @disabled($matchday === 1)
                                    class="shrink-0 rounded-lg border border-bundesliga/40 bg-bundesliga/10
                                        px-3 py-2.5 text-xs font-bold text-bundesliga
                                        outline-none transition hover:bg-bundesliga/20
                                        disabled:cursor-not-allowed disabled:opacity-40
                                        disabled:text-black disabled:bg-white disabled:border-gray-400
                                        sm:px-4 sm:text-sm"
                                >
                                    <span class="sm:hidden">←</span>
                                    <span class="hidden sm:inline">← Vorheriger</span>
                                </button>


                                {{-- Matchday selector --}}
                                <select
                                    wire:model.live="matchday"
                                    class="min-w-0 flex-1 rounded-lg border border-bundesliga/40
                                        bg-bundesliga/10 px-2 py-2.5 text-center text-xs font-bold
                                        text-bundesliga outline-none transition hover:bg-bundesliga/20
                                        focus:border-bundesliga focus:ring-2 focus:ring-bundesliga/30
                                        sm:h-auto sm:flex-none sm:px-4 sm:text-sm"
                                >

                                    @foreach ($this->availableMatchdays as $availableMatchday)

                                        <option value="{{ $availableMatchday }}">
                                            Spieltag {{ $availableMatchday }}
                                        </option>

                                    @endforeach

                                </select>


                                <button
                                    wire:click="nextMatchday"
                                    @disabled($matchday === $this->maxMatchday)
                                    class="shrink-0 rounded-lg border border-bundesliga/40 bg-bundesliga/10
                                        px-3 py-2.5 text-xs font-bold text-bundesliga
                                        outline-none transition hover:bg-bundesliga/20
                                        disabled:cursor-not-allowed disabled:opacity-40
                                        disabled:text-black disabled:bg-white disabled:border-gray-400
                                        sm:px-4 sm:text-sm"
                                >
                                    <span class="sm:hidden">→</span>
                                    <span class="hidden sm:inline">Nächster →</span>
                                </button>

                            </div>


                            {{-- Form/history legend --}}
                            <div class="mt-4 flex justify-center border-t border-gray-200 pt-3">

                                <div class="flex flex-wrap justify-center gap-x-4 gap-y-2 text-[12px] font-medium text-gray-600">

                                    <div class="flex items-center gap-1.5">
                                        Letzte 5 Spiele
                                    </div>


                                    {{-- Win --}}
                                    <div class="flex items-center gap-1.5">

                                        <span
                                            class="flex h-5 w-5 shrink-0 items-center justify-center
                                                rounded-full bg-green-500 text-[9px] font-bold text-white"
                                        >
                                            S
                                        </span>

                                        <span>Sieg</span>

                                    </div>


                                    {{-- Draw --}}
                                    <div class="flex items-center gap-1.5">

                                        <span
                                            class="flex h-5 w-5 shrink-0 items-center justify-center
                                                rounded-full bg-gray-400 text-[9px] font-bold text-white"
                                        >
                                            U
                                        </span>

                                        <span>Unentschieden</span>

                                    </div>


                                    {{-- Loss --}}
                                    <div class="flex items-center gap-1.5">

                                        <span
                                            class="flex h-5 w-5 shrink-0 items-center justify-center
                                                rounded-full bg-bundesliga text-[9px] font-bold text-white"
                                        >
                                            N
                                        </span>

                                        <span>Niederlage</span>

                                    </div>


                                    {{-- No result --}}
                                    <div class="flex items-center gap-1.5">

                                        <span
                                            class="flex h-5 w-5 shrink-0 items-center justify-center
                                                rounded-full bg-gray-200 text-[9px] font-bold text-gray-600"
                                        >
                                            X
                                        </span>

                                        <span>Kein Ergebnis</span>

                                    </div>

                                </div>

                            </div>

                        </div>


                        {{-- Fixtures --}}
                        <div class="space-y-2 sm:space-y-4">

                            @php
                                $fixtures = $this->fixtures;
                                $leagueData = $this->leagueData;
                                $standings = $leagueData['standings'];
                                $forms = $leagueData['forms'];
                            @endphp


                            @foreach ($fixtures as $fixture)

                                @php
                                    $homePosition = $this->teamPositionFromStandings(
                                        $standings,
                                        $fixture->home_team_id
                                    );

                                    $awayPosition = $this->teamPositionFromStandings(
                                        $standings,
                                        $fixture->away_team_id
                                    );

                                    $homeForm = $this->teamFormFromResults(
                                        $forms,
                                        $fixture->home_team_id
                                    );

                                    $awayForm = $this->teamFormFromResults(
                                        $forms,
                                        $fixture->away_team_id
                                    );

                                    $isLive = in_array(
                                        $fixture->status,
                                        ['IN_PLAY', 'PAUSED']
                                    );
                                @endphp


                                {{-- Match card --}}
                                <div
                                    wire:key="fixture-{{ $fixture->id }}"
                                    class="overflow-hidden rounded-2xl border border-gray-300 bg-white shadow-sm
                                        transition hover:border-bundesliga/40 hover:shadow-md"
                                >

                                    {{-- Kickoff header --}}
                                    <div
                                        class="border-b border-gray-300 bg-gray-50 px-4 py-3
                                            max-sm:py-1.5"
                                    >

                                        <span class="text-sm font-semibold text-gray-700 max-sm:text-xs">
                                            {{ $fixture->kickoff_at
                                                ->timezone('Europe/Berlin')
                                                ->format('D, d.m. H:i') }}
                                        </span>

                                    </div>


                                    <div class="px-5 py-6 sm:px-8 max-sm:px-3 max-sm:py-3">

                                        {{-- Teams + score --}}
                                        <div
                                            class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)]
                                                items-stretch gap-2 sm:gap-8 max-sm:gap-1"
                                        >

                                            {{-- HOME SIDE --}}
                                            <div
                                                class="grid min-w-0 grid-cols-[minmax(0,1fr)_auto]
                                                    items-stretch"
                                            >

                                                {{-- Home crest space --}}
                                                <div class="hidden min-w-0 items-center justify-center sm:flex">

                                                    @if ($fixture->homeTeam?->crest)

                                                        <img
                                                            src="{{ $fixture->homeTeam->crest }}"
                                                            alt="{{ $fixture->homeTeam->name }}"
                                                            class="h-20 w-20 object-contain"
                                                        >

                                                    @endif

                                                </div>


                                                {{-- Home name + form --}}
                                                <div class="min-w-0">

                                                    <div
                                                        class="flex min-w-0 items-center justify-end gap-1.5
                                                            text-base font-bold text-gray-900
                                                            sm:gap-2 sm:text-lg max-sm:text-[13px]"
                                                    >

                                                        <span
                                                            class="shrink-0 text-sm font-semibold
                                                                text-bundesliga/70 max-sm:text-xs"
                                                        >
                                                            #{{ $homePosition }}
                                                        </span>

                                                        <span class="min-w-0 truncate">
                                                            {{ $fixture->homeTeam?->short_name
                                                                ?? $fixture->homeTeam?->name }}
                                                        </span>

                                                    </div>


                                                    {{-- Home form --}}
                                                    <div class="mt-2 flex items-center justify-end gap-1 max-sm:mt-1">

                                                        @foreach (range(0, 4) as $index)

                                                            @php
                                                                $result = $homeForm->get($index);
                                                                $isLatest = $result !== null && $index === 4;
                                                            @endphp

                                                            <span
                                                                class="flex shrink-0 items-center justify-center rounded-full font-bold
                                                                    {{ $isLatest
                                                                        ? 'h-7 w-7 text-[11px] max-sm:h-5 max-sm:w-5 max-sm:text-[9px]'
                                                                        : 'h-5 w-5 text-[9px] max-sm:h-4 max-sm:w-4 max-sm:text-[7px]' }}
                                                                    {{ match ($result) {
                                                                        'W' => 'bg-green-500 text-white',
                                                                        'L' => 'bg-bundesliga text-white',
                                                                        'D' => 'bg-gray-400 text-white',
                                                                        default => 'bg-gray-200 text-gray-600',
                                                                    } }}"
                                                            >
                                                                {{ match ($result) {
                                                                    'W' => 'S',
                                                                    'D' => 'U',
                                                                    'L' => 'N',
                                                                    default => 'X',
                                                                } }}
                                                            </span>

                                                        @endforeach

                                                    </div>

                                                </div>

                                            </div>


                                            {{-- SCORE --}}
                                            <div
                                                class="flex min-w-20 items-center justify-center
                                                    pt-0.5 max-sm:min-w-[48px]"
                                            >

                                                @if ($fixture->home_score !== null)

                                                    <div
                                                        class="rounded-lg bg-bundesliga/10 px-4 py-2
                                                            text-xl font-extrabold
                                                            max-sm:px-2 max-sm:py-0.5 max-sm:text-base
                                                            {{ $isLive ? 'text-red-600' : 'text-gray-900' }}"
                                                    >

                                                        <span>
                                                            {{ $fixture->home_score }}
                                                        </span>

                                                        <span
                                                            class="mx-1 max-sm:mx-0.5
                                                                {{ $isLive ? 'text-red-400' : 'text-gray-500' }}"
                                                        >
                                                            :
                                                        </span>

                                                        <span>
                                                            {{ $fixture->away_score }}
                                                        </span>

                                                    </div>

                                                @else

                                                    <div
                                                        class="px-4 py-2 text-2xl font-bold text-gray-400
                                                            max-sm:px-2 max-sm:py-0.5 max-sm:text-lg"
                                                    >
                                                        –
                                                    </div>

                                                @endif

                                            </div>


                                            {{-- AWAY SIDE --}}
                                            <div
                                                class="grid min-w-0 grid-cols-[auto_minmax(0,1fr)]
                                                    items-stretch"
                                            >

                                                {{-- Away name + form --}}
                                                <div class="min-w-0">

                                                    <div
                                                        class="flex min-w-0 items-center justify-start gap-1.5
                                                            text-base font-bold text-gray-900
                                                            sm:gap-2 sm:text-lg max-sm:text-[13px]"
                                                    >

                                                        <span
                                                            class="shrink-0 text-sm font-semibold
                                                                text-bundesliga/70 max-sm:text-xs"
                                                        >
                                                            #{{ $awayPosition }}
                                                        </span>

                                                        <span class="min-w-0 truncate">
                                                            {{ $fixture->awayTeam?->short_name
                                                                ?? $fixture->awayTeam?->name }}
                                                        </span>

                                                    </div>


                                                    {{-- Away form --}}
                                                    <div class="mt-2 flex items-center justify-end gap-1 max-sm:mt-1">

                                                        @foreach (range(0, 4) as $index)

                                                            @php
                                                                $result = $awayForm->get($index);
                                                                $isLatest = $result !== null && $index === 4;
                                                            @endphp

                                                            <span
                                                                class="flex shrink-0 items-center justify-center rounded-full font-bold
                                                                    {{ $isLatest
                                                                        ? 'h-7 w-7 text-[11px] max-sm:h-5 max-sm:w-5 max-sm:text-[9px]'
                                                                        : 'h-5 w-5 text-[9px] max-sm:h-4 max-sm:w-4 max-sm:text-[7px]' }}
                                                                    {{ match ($result) {
                                                                        'W' => 'bg-green-500 text-white',
                                                                        'L' => 'bg-bundesliga text-white',
                                                                        'D' => 'bg-gray-400 text-white',
                                                                        default => 'bg-gray-200 text-gray-600',
                                                                    } }}"
                                                            >
                                                                {{ match ($result) {
                                                                    'W' => 'S',
                                                                    'D' => 'U',
                                                                    'L' => 'N',
                                                                    default => 'X',
                                                                } }}
                                                            </span>

                                                        @endforeach

                                                    </div>

                                                </div>


                                                {{-- Away crest space --}}
                                                <div class="hidden min-w-0 items-center justify-center sm:flex">

                                                    @if ($fixture->awayTeam?->crest)

                                                        <img
                                                            src="{{ $fixture->awayTeam->crest }}"
                                                            alt="{{ $fixture->awayTeam->name }}"
                                                            class="h-20 w-20 object-contain"
                                                        >

                                                    @endif

                                                </div>

                                            </div>

                                        </div>


                                        {{-- Prediction --}}
                                        @if (!$fixture->kickoff_at->isPast())

                                            <div
                                                class="mt-6 border-t border-gray-200 pt-5
                                                    max-sm:mt-3 max-sm:pt-2"
                                            >

                                                <div class="flex w-full flex-col items-center">

                                                    <div class="mb-4 text-center max-sm:mb-1">

                                                        <span
                                                            class="text-xs font-extrabold uppercase
                                                                tracking-widest text-bundesliga
                                                                max-sm:text-[10px]"
                                                        >
                                                            {{ $this->actingForName ? 'Tipp für '.$this->actingForName : 'Dein Tipp' }}
                                                        </span>

                                                    </div>


                                                    <div class="flex items-start justify-center gap-2">

                                                        {{-- Home prediction --}}
                                                        <div class="flex w-16 flex-col items-center max-sm:w-10">

                                                            <input
                                                                type="text"
                                                                inputmode="numeric"
                                                                wire:model="predictions.{{ $fixture->id }}.home"
                                                                wire:blur="savePrediction({{ $fixture->id }})"
                                                                class="h-11 w-16 rounded-lg border-2 border-gray-300
                                                                    bg-white text-center text-base font-bold
                                                                    text-gray-900 outline-none transition
                                                                    hover:border-gray-400
                                                                    focus:border-bundesliga
                                                                    focus:ring-4 focus:ring-bundesliga/20
                                                                    max-sm:h-8 max-sm:w-14 max-sm:text-sm"
                                                            >

                                                            <div class="h-6 max-sm:h-3">

                                                                @if (
                                                                    isset($predictions[$fixture->id]['home']) &&
                                                                    is_numeric($predictions[$fixture->id]['home']) &&
                                                                    (int) $predictions[$fixture->id]['home'] >= 10
                                                                )

                                                                    <p
                                                                        class="mt-1 text-xs font-semibold
                                                                            text-bundesliga max-sm:text-[9px]"
                                                                    >
                                                                        Bist du sicher?
                                                                    </p>

                                                                @endif

                                                            </div>

                                                        </div>


                                                        {{-- Colon --}}
                                                        <div
                                                            class="flex h-11 w-4 items-center justify-center
                                                                text-lg font-extrabold text-bundesliga
                                                                max-sm:h-8 max-sm:text-sm"
                                                        >
                                                            :
                                                        </div>


                                                        {{-- Away prediction --}}
                                                        <div class="flex w-16 flex-col items-center max-sm:w-10">

                                                            <input
                                                                type="text"
                                                                inputmode="numeric"
                                                                wire:model="predictions.{{ $fixture->id }}.away"
                                                                wire:blur="savePrediction({{ $fixture->id }})"
                                                                class="h-11 w-16 rounded-lg border-2 border-gray-300
                                                                    bg-white text-center text-base font-bold
                                                                    text-gray-900 outline-none transition
                                                                    hover:border-gray-400
                                                                    focus:border-bundesliga
                                                                    focus:ring-4 focus:ring-bundesliga/20
                                                                    max-sm:h-8 max-sm:w-14 max-sm:text-sm"
                                                            >

                                                            <div class="h-6 max-sm:h-3">

                                                                @if (
                                                                    isset($predictions[$fixture->id]['away']) &&
                                                                    is_numeric($predictions[$fixture->id]['away']) &&
                                                                    (int) $predictions[$fixture->id]['away'] >= 10
                                                                )

                                                                    <p
                                                                        class="mt-1 text-xs font-semibold
                                                                            text-bundesliga max-sm:text-[9px]"
                                                                    >
                                                                        Bist du sicher?
                                                                    </p>

                                                                @endif

                                                            </div>

                                                        </div>

                                                    </div>

                                                </div>

                                            </div>

                                        @else

                                            {{-- Closed prediction --}}
                                            <div
                                                class="mt-6 border-t border-gray-200 pt-5
                                                    max-sm:mt-3 max-sm:pt-2"
                                            >

                                                @if (isset($predictions[$fixture->id]))

                                                    <div class="flex w-full flex-col items-center">

                                                        <div class="mb-4 text-center max-sm:mb-1">

                                                            <span
                                                                class="text-xs font-extrabold uppercase
                                                                    tracking-widest text-gray-600
                                                                    max-sm:text-[10px]"
                                                            >
                                                                {{ $this->actingForName ? 'Tipp für '.$this->actingForName : 'Dein Tipp' }}
                                                            </span>

                                                        </div>


                                                        <div class="flex items-center justify-center gap-3">

                                                            <div
                                                                class="w-20 rounded-xl border border-gray-300
                                                                    bg-gray-100 p-3 text-center text-lg
                                                                    font-extrabold text-gray-800
                                                                    max-sm:w-14 max-sm:p-1.5 max-sm:text-sm"
                                                            >
                                                                {{ $predictions[$fixture->id]['home'] }}
                                                            </div>

                                                            <div
                                                                class="text-lg font-extrabold text-gray-500
                                                                    max-sm:text-sm"
                                                            >
                                                                :
                                                            </div>

                                                            <div
                                                                class="w-20 rounded-xl border border-gray-300
                                                                    bg-gray-100 p-3 text-center text-lg
                                                                    font-extrabold text-gray-800
                                                                    max-sm:w-14 max-sm:p-1.5 max-sm:text-sm"
                                                            >
                                                                {{ $predictions[$fixture->id]['away'] }}
                                                            </div>

                                                        </div>

                                                    </div>

                                                @endif


                                                <div
                                                    class="mt-4 text-center text-sm font-medium
                                                        text-gray-600 max-sm:mt-1.5 max-sm:text-xs"
                                                >
                                                    Tippen geschlossen.
                                                </div>

                                            </div>

                                        @endif

                                    </div>

                                </div>

                            @endforeach


                            {{-- Save --}}
                            @if ($this->fixtures->contains(fn ($fixture) => !$fixture->kickoff_at->isPast()))

                                <div
                                    class="pt-2 sm:pt-4"
                                    x-data="{ saved: false }"
                                    x-on:predictions-saved.window="
                                        saved = true;
                                        setTimeout(() => saved = false, 3000);
                                    "
                                >

                                    <button
                                        type="button"
                                        wire:click="saveAllPredictions"
                                        wire:loading.attr="disabled"
                                        wire:target="saveAllPredictions"
                                        class="w-full rounded-xl bg-bundesliga px-5 py-3
                                            text-sm font-extrabold text-white shadow-sm
                                            transition hover:opacity-90
                                            focus:outline-none focus:ring-4
                                            focus:ring-bundesliga/20
                                            disabled:cursor-not-allowed disabled:opacity-60"
                                    >

                                        <span wire:loading.remove wire:target="saveAllPredictions">
                                            Tipp speichern
                                        </span>

                                        <span wire:loading wire:target="saveAllPredictions">
                                            Speichern...
                                        </span>

                                    </button>


                                    {{-- Confirmation --}}
                                    <div
                                        x-show="saved"
                                        x-transition.opacity.duration.200ms
                                        class="mt-2 text-center text-sm font-semibold text-green-600"
                                        style="display: none;"
                                    >
                                        ✓ Tipps erfolgreich gespeichert
                                    </div>

                                </div>

                            @endif


                            {{-- Back to top --}}
                            <div class="flex justify-center pt-4 pb-4">

                                <button
                                    type="button"
                                    onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                                    class="rounded-lg border border-gray-300 bg-white px-5 py-2.5
                                        text-sm font-semibold text-gray-600 shadow-sm transition
                                        hover:border-bundesliga hover:bg-bundesliga/5
                                        hover:text-bundesliga"
                                >
                                    ↑ Nach oben
                                </button>

                            </div>

                            {{-- Print --}}
                            <div class="flex flex-col justify-center gap-2 border-t border-gray-200 pt-4 pb-4 sm:flex-row">

                                @foreach ([
                                    'Spieltag drucken' => route('matches.print', $matchday),
                                    'Alle Spieltage drucken' => route('matches.print'),
                                ] as $label => $url)

                                    <a
                                        wire:key="print-{{ $loop->index }}"
                                        href="{{ $url }}"
                                        target="_blank"
                                        class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-center
                                            text-sm font-semibold text-gray-600 shadow-sm transition
                                            hover:border-bundesliga hover:bg-bundesliga/5 hover:text-bundesliga"
                                    >
                                        🖨 {{ $label }}
                                    </a>

                                @endforeach

                            </div>

                        </div>

                    </div>


                    {{-- RIGHT: League table --}}
                    <aside class="hidden lg:sticky lg:top-24 lg:block">

                        <div
                            class="overflow-hidden rounded-2xl border border-gray-300
                                bg-white shadow-sm"
                        >

                            {{-- Table header --}}
                            <div class="border-b border-gray-300 bg-gray-50 px-5 py-4">

                                <div class="flex items-center gap-3">

                                    <img
                                        src="{{ asset('images/Bundesliga-logo.png') }}"
                                        alt="Bundesliga"
                                        class="h-7 w-auto"
                                    >

                                    <h2 class="text-lg font-extrabold text-gray-900">
                                        Ligatabelle
                                    </h2>

                                </div>

                            </div>


                            {{-- Table --}}
                            <div class="p-3">

                                <table class="w-full text-sm">

                                    <thead>

                                        <tr
                                            class="border-b border-gray-200 text-xs
                                                font-bold uppercase tracking-wider text-gray-500"
                                        >

                                            <th class="w-10 px-2 py-2 text-left">
                                                #
                                            </th>

                                            <th class="px-2 py-2 text-left">
                                                Team
                                            </th>

                                            <th class="w-16 px-2 py-2 text-right">
                                                Pkt.
                                            </th>

                                        </tr>

                                    </thead>


                                    <tbody>

                                        @foreach ($this->leagueData['standings'] as $standing)

                                            @php
                                                $positionClass = match (true) {
                                                    $standing['position'] <= 4 => 'text-blue-600',
                                                    $standing['position'] === 5 => 'text-green-600',
                                                    $standing['position'] === 6 => 'text-orange-500',
                                                    $standing['position'] === 16 => 'text-red-400',
                                                    $standing['position'] >= 17 => 'text-red-800',
                                                    default => 'text-gray-800',
                                                };
                                            @endphp


                                            <tr class="border-b border-gray-100 last:border-b-0">

                                                {{-- Position --}}
                                                <td
                                                    class="w-10 px-2 py-2.5 font-extrabold
                                                        {{ $positionClass }}"
                                                >
                                                    {{ $standing['position'] }}
                                                </td>


                                                {{-- Team: crest + name --}}
                                                <td
                                                    class="px-2 py-2.5 font-semibold
                                                        {{ $positionClass }}"
                                                >

                                                    <div class="flex items-center gap-1">

                                                        @if ($standing['team']?->crest)

                                                            <img
                                                                src="{{ $standing['team']->crest }}"
                                                                alt="{{ $standing['team']->name }}"
                                                                class="hidden h-5 w-5 shrink-0
                                                                    object-contain sm:block"
                                                            >

                                                        @endif

                                                        <span class="pl-1">
                                                            {{ $standing['team']->short_name
                                                                ?? $standing['team']->name }}
                                                        </span>

                                                    </div>

                                                </td>


                                                {{-- Points --}}
                                                <td
                                                    class="w-16 px-2 py-2.5 text-right
                                                        font-extrabold text-gray-900"
                                                >
                                                    {{ $standing['points'] }}
                                                </td>

                                            </tr>

                                        @endforeach

                                    </tbody>

                                </table>


                                {{-- Placement legend --}}
                                <div class="mt-3 border-t border-gray-200 pt-3">

                                    <div
                                        class="mb-2 text-[10px] font-extrabold uppercase
                                            tracking-widest text-gray-500"
                                    >
                                        Platzierungen
                                    </div>


                                    <div class="space-y-1.5 text-[11px] font-medium text-gray-600">

                                        <div class="flex items-center gap-2">

                                            <span class="h-3 w-1 shrink-0 rounded-full bg-blue-600"></span>

                                            <span>
                                                Champions League
                                                <span class="font-bold text-gray-800">
                                                    1–4
                                                </span>
                                            </span>

                                        </div>


                                        <div class="flex items-center gap-2">

                                            <span class="h-3 w-1 shrink-0 rounded-full bg-green-600"></span>

                                            <span>
                                                Europa League
                                                <span class="font-bold text-gray-800">
                                                    5
                                                </span>
                                            </span>

                                        </div>


                                        <div class="flex items-center gap-2">

                                            <span class="h-3 w-1 shrink-0 rounded-full bg-orange-500"></span>

                                            <span>
                                                Conference League
                                                <span class="font-bold text-gray-800">
                                                    6
                                                </span>
                                            </span>

                                        </div>


                                        <div class="flex items-center gap-2">

                                            <span class="h-3 w-1 shrink-0 rounded-full bg-red-400"></span>

                                            <span>
                                                Relegations-Playoff
                                                <span class="font-bold text-gray-800">
                                                    16
                                                </span>
                                            </span>

                                        </div>


                                        <div class="flex items-center gap-2">

                                            <span class="h-3 w-1 shrink-0 rounded-full bg-red-800"></span>

                                            <span>
                                                Direkter Abstieg
                                                <span class="font-bold text-gray-800">
                                                    17–18
                                                </span>
                                            </span>

                                        </div>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </aside>

                </div>

            </div>

        </div>

    </div>

</div>