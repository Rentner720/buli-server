<?php

use App\Models\Fixture;
use App\Models\Prediction;
use App\Models\UserSeason;
use App\Services\LeagueTableService;
use Livewire\Component;

new class extends Component
{
    public int $matchday = 1;

    public array $predictions = [];

    public function mount(): void
    {
        $this->matchday = $this->determineMatchday();

        $this->loadPredictions();
    }

    private function determineMatchday(): int
    {
        $nextMatchday = Fixture::query()
            ->where('kickoff_at', '>=', now())
            ->orderBy('kickoff_at')
            ->value('matchday');

        if ($nextMatchday !== null) {
            return (int) $nextMatchday;
        }

        return (int) (
            Fixture::query()
                ->orderByDesc('matchday')
                ->value('matchday')
            ?? 1
        );
    }

    public function loadPredictions(): void
    {
        $this->predictions = Prediction::query()
            ->where('user_id', auth()->id())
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
            'user_id' => auth()->id(),
            'season' => $fixture->season,
        ]);

        Prediction::updateOrCreate(
            [
                'user_id' => auth()->id(),
                'fixture_id' => $fixtureId,
            ],
            [
                'home_score' => (int) $homeScore,
                'away_score' => (int) $awayScore,
            ],
        );
    }

    public function nextMatchday(): void
    {
        if ($this->matchday < $this->maxMatchday) {
            $this->matchday++;
        }
    }

    public function previousMatchday(): void
    {
        if ($this->matchday > 1) {
            $this->matchday--;
        }
    }

    public function getMaxMatchdayProperty(): int
    {
        return (int) (Fixture::query()->max('matchday') ?? 1);
    }

    public function getFixturesProperty()
    {
        return Fixture::query()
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
            ->whereNotNull('matchday')
            ->orderBy('matchday')
            ->pluck('matchday')
            ->unique()
            ->values();
    }
};
?>

<div class="min-h-screen bg-gray-50 px-4 py-8 text-gray-900 sm:px-6 lg:px-8">

    <div class="mx-auto max-w-7xl">

        {{-- Page header --}}
        <div class="mb-8 text-center">

            <div class="mb-3 flex items-center justify-center gap-3">

                <img
                    src="{{ asset('images/Bundesliga-logo.svg') }}"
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

                        {{-- Matchday navigation --}}
                        <div class="mb-8 rounded-xl border border-gray-200 bg-gray-50 p-4 shadow-sm">

                            <div class="flex h-11 items-center justify-between gap-3">

                                <button
                                    wire:click="previousMatchday"
                                    @disabled($matchday === 1)
                                    class="rounded-lg border border-bundesliga/40 bg-bundesliga/10
                                        px-4 py-2.5 pr-9 text-sm font-bold text-bundesliga
                                        outline-none transition hover:bg-bundesliga/20
                                        disabled:cursor-not-allowed disabled:opacity-40
                                        disabled:text-black disabled:bg-white disabled:border-gray-400"
                                >
                                    ← Vorheriger
                                </button>

                                <select
                                    wire:model.live="matchday"
                                    class="h-11 rounded-lg border border-bundesliga/40 bg-bundesliga/10
                                        px-4 py-2.5 pr-9 text-sm font-bold text-bundesliga
                                        outline-none transition hover:bg-bundesliga/20
                                        focus:border-bundesliga focus:ring-2 focus:ring-bundesliga/30"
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
                                    class="rounded-lg border border-bundesliga/40 bg-bundesliga/10
                                        px-4 py-2.5 pr-9 text-sm font-bold text-bundesliga
                                        outline-none transition hover:bg-bundesliga/20
                                        disabled:cursor-not-allowed disabled:opacity-40
                                        disabled:text-black disabled:bg-white disabled:border-gray-400"
                                >
                                    Nächster →
                                </button>

                            </div>

                        </div>


                        {{-- Fixtures --}}
                        <div class="space-y-4">

                            @foreach ($this->fixtures as $fixture)

                                @php
                                    $standings = $this->leagueData['standings'];
                                    $forms = $this->leagueData['forms'];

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
                                @endphp

                                {{-- Match card --}}
                                <div
                                    class="overflow-hidden rounded-2xl border border-gray-300 bg-white shadow-sm
                                        transition hover:border-bundesliga/40 hover:shadow-md"
                                >

                                    {{-- Kickoff header --}}
                                    <div class="border-b border-gray-300 bg-gray-50 px-4 py-3 text-center">

                                        <span class="text-sm font-semibold text-gray-700">
                                            {{ $fixture->kickoff_at
                                                ->timezone('Europe/Berlin')
                                                ->format('D, d.m. H:i') }}
                                        </span>

                                    </div>


                                    <div class="px-5 py-6 sm:px-8">

                                        {{-- Teams + score --}}
                                        <div class="grid grid-cols-[1fr_auto_1fr] items-start gap-4 sm:gap-8">

                                            {{-- Home team --}}
                                            <div class="min-w-0 text-right">

                                                <div class="text-base font-bold text-gray-900 sm:text-lg">

                                                    <span class="mr-1 text-sm font-semibold text-bundesliga/70">
                                                        #{{ $homePosition }}
                                                    </span>

                                                    {{ $fixture->home_team_short ?? $fixture->home_team }}

                                                </div>

                                                <div class="mt-2 flex justify-end gap-1">

                                                    @foreach (range(0, 4) as $index)

                                                        @php
                                                            $result = $homeForm->get($index);
                                                        @endphp

                                                        <span
                                                            class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full
                                                                text-[10px] font-bold
                                                                {{ match ($result) {
                                                                    'W' => 'bg-green-500 text-white',
                                                                    'L' => 'bg-bundesliga text-white',
                                                                    'D' => 'bg-gray-400 text-white',
                                                                    default => 'bg-gray-200 text-gray-600',
                                                                } }}"
                                                        >
                                                            {{ $result ?? 'X' }}
                                                        </span>

                                                    @endforeach

                                                </div>

                                            </div>


                                            {{-- Score --}}
                                            <div class="flex min-w-20 items-center justify-center pt-0.5">

                                                @if ($fixture->home_score !== null)

                                                    <div
                                                        class="rounded-lg bg-bundesliga/10 px-4 py-2
                                                            text-xl font-extrabold text-bundesliga"
                                                    >
                                                        <span>{{ $fixture->home_score }}</span>

                                                        <span class="mx-1 text-bundesliga/60">
                                                            :
                                                        </span>

                                                        <span>{{ $fixture->away_score }}</span>
                                                    </div>

                                                @else

                                                    <div class="px-4 py-2 text-2xl font-bold text-gray-400">
                                                        –
                                                    </div>

                                                @endif

                                            </div>


                                            {{-- Away team --}}
                                            <div class="min-w-0">

                                                <div class="text-base font-bold text-gray-900 sm:text-lg">

                                                    <span class="mr-1 text-sm font-semibold text-bundesliga/70">
                                                        #{{ $awayPosition }}
                                                    </span>

                                                    {{ $fixture->away_team_short ?? $fixture->away_team }}

                                                </div>

                                                <div class="mt-2 flex gap-1">

                                                    @foreach (range(0, 4) as $index)

                                                        @php
                                                            $result = $awayForm->get($index);
                                                        @endphp

                                                        <span
                                                            class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full
                                                                text-[10px] font-bold
                                                                {{ match ($result) {
                                                                    'W' => 'bg-green-500 text-white',
                                                                    'L' => 'bg-bundesliga text-white',
                                                                    'D' => 'bg-gray-400 text-white',
                                                                    default => 'bg-gray-200 text-gray-600',
                                                                } }}"
                                                        >
                                                            {{ $result ?? 'X' }}
                                                        </span>

                                                    @endforeach

                                                </div>

                                            </div>

                                        </div>


                                        {{-- Prediction --}}
                                        @if (!$fixture->kickoff_at->isPast())

                                            <div class="mt-6 border-t border-gray-200 pt-5">

                                                <div class="flex w-full flex-col items-center">

                                                    <div class="mb-4 text-center">

                                                        <span
                                                            class="text-xs font-extrabold uppercase tracking-widest text-bundesliga"
                                                        >
                                                            Dein Tipp
                                                        </span>

                                                    </div>

                                                    <div class="flex items-start justify-center gap-2">

                                                        {{-- Home prediction --}}
                                                        <div class="flex w-16 flex-col items-center">

                                                            <input
                                                                type="text"
                                                                inputmode="numeric"
                                                                wire:model="predictions.{{ $fixture->id }}.home"
                                                                wire:blur="savePrediction({{ $fixture->id }})"
                                                                class="h-11 w-16 rounded-lg border-2 border-gray-300 bg-white
                                                                    text-center text-base font-bold text-gray-900
                                                                    outline-none transition hover:border-gray-400
                                                                    focus:border-bundesliga
                                                                    focus:ring-4 focus:ring-bundesliga/20
                                                                    sm:h-12 sm:w-16 sm:text-lg"
                                                            >

                                                            <div class="h-6">

                                                                @if (
                                                                    isset($predictions[$fixture->id]['home']) &&
                                                                    is_numeric($predictions[$fixture->id]['home']) &&
                                                                    (int) $predictions[$fixture->id]['home'] >= 10
                                                                )

                                                                    <p class="mt-1 text-xs font-semibold text-bundesliga">
                                                                        Bist du sicher?
                                                                    </p>

                                                                @endif

                                                            </div>

                                                        </div>


                                                        {{-- Colon --}}
                                                        <div
                                                            class="flex h-11 w-4 items-center justify-center
                                                                text-lg font-extrabold text-bundesliga sm:h-12"
                                                        >
                                                            :
                                                        </div>


                                                        {{-- Away prediction --}}
                                                        <div class="flex w-16 flex-col items-center">

                                                            <input
                                                                type="text"
                                                                inputmode="numeric"
                                                                wire:model="predictions.{{ $fixture->id }}.away"
                                                                wire:blur="savePrediction({{ $fixture->id }})"
                                                                class="h-11 w-16 rounded-lg border-2 border-gray-300 bg-white
                                                                    text-center text-base font-bold text-gray-900
                                                                    outline-none transition hover:border-gray-400
                                                                    focus:border-bundesliga
                                                                    focus:ring-4 focus:ring-bundesliga/20
                                                                    sm:h-12 sm:w-16 sm:text-lg"
                                                            >

                                                            <div class="h-6">

                                                                @if (
                                                                    isset($predictions[$fixture->id]['away']) &&
                                                                    is_numeric($predictions[$fixture->id]['away']) &&
                                                                    (int) $predictions[$fixture->id]['away'] >= 10
                                                                )

                                                                    <p class="mt-1 text-xs font-semibold text-bundesliga">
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
                                            <div class="mt-6 border-t border-gray-200 pt-5">

                                                @if (isset($predictions[$fixture->id]))

                                                    <div class="flex w-full flex-col items-center">

                                                        <div class="mb-4 text-center">

                                                            <span
                                                                class="text-xs font-extrabold uppercase tracking-widest text-gray-600"
                                                            >
                                                                Dein Tipp
                                                            </span>

                                                        </div>

                                                        <div class="flex items-center justify-center gap-3">

                                                            <div
                                                                class="w-20 rounded-xl border border-gray-300 bg-gray-100
                                                                    p-3 text-center text-lg font-extrabold text-gray-800"
                                                            >
                                                                {{ $predictions[$fixture->id]['home'] }}
                                                            </div>

                                                            <div class="text-lg font-extrabold text-gray-500">
                                                                :
                                                            </div>

                                                            <div
                                                                class="w-20 rounded-xl border border-gray-300 bg-gray-100
                                                                    p-3 text-center text-lg font-extrabold text-gray-800"
                                                            >
                                                                {{ $predictions[$fixture->id]['away'] }}
                                                            </div>

                                                        </div>

                                                    </div>

                                                @endif

                                                <div class="mt-4 text-center text-sm font-medium text-gray-600">
                                                    Tippen geschlossen.
                                                </div>

                                            </div>

                                        @endif

                                    </div>

                                </div>

                            @endforeach


                            {{-- Back to top --}}
                            <div class="flex justify-center pt-4 pb-4">

                                <button
                                    type="button"
                                    onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                                    class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold
                                        text-gray-600 shadow-sm transition
                                        hover:border-bundesliga hover:bg-bundesliga/5 hover:text-bundesliga"
                                >
                                    ↑ Nach oben
                                </button>

                            </div>

                        </div>

                    </div>


                    {{-- RIGHT: League table --}}
                    <aside class="lg:sticky lg:top-24">

                        <div
                            class="overflow-hidden rounded-2xl border border-gray-300
                                bg-white shadow-sm"
                        >

                            {{-- Table header --}}
                            <div class="border-b border-gray-300 bg-gray-50 px-5 py-4">

                                <div class="flex items-center gap-3">

                                    <img
                                        src="{{ asset('images/Bundesliga-logo.svg') }}"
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

                                                <td class="px-2 py-2.5 font-extrabold {{ $positionClass }}">
                                                    {{ $standing['position'] }}
                                                </td>

                                                <td class="px-2 py-2.5 font-semibold {{ $positionClass }}">
                                                    {{ $standing['team']->short_name
                                                        ?? $standing['team']->name }}
                                                </td>

                                                <td class="px-2 py-2.5 text-right font-extrabold text-gray-900">
                                                    {{ $standing['points'] }}
                                                </td>

                                            </tr>

                                        @endforeach

                                    </tbody>

                                </table>

                            </div>

                        </div>

                    </aside>

                </div>

            </div>

        </div>

    </div>

</div>