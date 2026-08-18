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
        if ($this->matchday < 34) {
            $this->matchday++;
        }
    }

    public function previousMatchday(): void
    {
        if ($this->matchday > 1) {
            $this->matchday--;
        }
    }

    public function getFixturesProperty()
    {
        return Fixture::query()
            ->where('matchday', $this->matchday)
            ->orderBy('kickoff_at')
            ->get();
    }

    public function teamPosition(int $season, int $teamId): ?int
    {
        return app(LeagueTableService::class)
            ->positionForTeam($season, $teamId);
    }

    public function teamForm(int $season, int $teamId)
    {
        return app(LeagueTableService::class)
            ->lastFiveResults($season, $teamId);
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

        $standings = $service->currentSeason($season);

        $forms = $service->lastFiveResultsForTeams(
            $season,
            $teamIds
        );

        return [
            'standings' => $standings,
            'forms' => $forms,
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

<div class="min-h-screen p-6">

    <div class="mx-auto max-w-4xl">

        <div class="mb-8 flex items-center justify-between">

            <button
                wire:click="previousMatchday"
                @disabled($matchday === 1)
                class="rounded border px-4 py-2 disabled:opacity-40"
            >
                ← Vorheriger
            </button>

            <div class="text-center">
                <h1 class="text-3xl font-bold">
                    Spieltag {{ $matchday }}
                </h1>

                <p class="text-gray-500">
                    Bundesliga {{ $this->fixtures->first()?->season ?? 2026 }}/{{ substr(($this->fixtures->first()?->season ?? 2026) + 1, -2) }}
                </p>
            </div>

            <button
                wire:click="nextMatchday"
                @disabled($matchday === 34)
                class="rounded border px-4 py-2 disabled:opacity-40"
            >
                Nächster →
            </button>

        </div>

        <div class="mb-6 flex justify-center">
            <select
                wire:model.live="matchday"
                class="rounded border px-4 py-2"
            >
                @foreach ($this->availableMatchdays as $availableMatchday)
                    <option value="{{ $availableMatchday }}">
                        Spieltag {{ $availableMatchday }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="space-y-3">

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

                <div class="rounded-lg border bg-white p-4 shadow-sm">

                    <div class="mb-3 text-center text-sm text-gray-500">
                        {{ $fixture->kickoff_at
                            ->timezone('Europe/Berlin')
                            ->format('D, d.m. H:i') }}
                    </div>

                    <div class="grid grid-cols-[1fr_auto_1fr] items-start gap-6">

                        {{-- Home team --}}
                        <div class="min-w-0 text-right">

                            <div class="font-medium">
                                <span class="text-gray-400">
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
                                        class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-bold
                                            {{ match ($result) {
                                                'W' => 'bg-green-500 text-white',
                                                'L' => 'bg-red-500 text-white',
                                                'D' => 'bg-gray-300 text-gray-700',
                                                default => 'bg-gray-200 text-gray-500',
                                            } }}"
                                    >
                                        {{ $result ?? '×' }}
                                    </span>
                                @endforeach
                            </div>

                        </div>

                        {{-- Score --}}
                        <div class="w-16 text-center text-lg font-bold">
                            @if ($fixture->home_score !== null)
                                <span class="inline-flex items-center justify-center gap-1">
                                    <span>{{ $fixture->home_score }}</span>
                                    <span>:</span>
                                    <span>{{ $fixture->away_score }}</span>
                                </span>
                            @else
                                -
                            @endif
                        </div>

                        {{-- Away team --}}
                        <div class="min-w-0">

                            <div class="font-medium">
                                <span class="text-gray-400">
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
                                        class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-bold
                                            {{ match ($result) {
                                                'W' => 'bg-green-500 text-white',
                                                'L' => 'bg-red-500 text-white',
                                                'D' => 'bg-gray-300 text-gray-700',
                                                default => 'bg-gray-200 text-gray-500',
                                            } }}"
                                    >
                                        {{ $result ?? '×' }}
                                    </span>
                                @endforeach
                            </div>

                        </div>

                    </div>

                    @if (!$fixture->kickoff_at->isPast())

                        <div class="mt-4 border-t pt-4">

                            <div class="text-center">

                                <div class="flex items-start justify-center gap-2">

                                    <div class="w-24">

                                        <input
                                            type="text"
                                            inputmode="numeric"
                                            wire:model="predictions.{{ $fixture->id }}.home"
                                            wire:blur="savePrediction({{ $fixture->id }})"
                                            class="w-16 rounded border p-2 text-center"
                                        >

                                        <div class="h-8">
                                            @if (
                                                isset($predictions[$fixture->id]['home']) &&
                                                is_numeric($predictions[$fixture->id]['home']) &&
                                                (int) $predictions[$fixture->id]['home'] >= 10
                                            )
                                                <p class="mt-1 text-xs text-red-600">
                                                    Bist du sicher?
                                                </p>
                                            @endif
                                        </div>

                                    </div>

                                    <div class="pt-2 font-bold">
                                        :
                                    </div>

                                    <div class="w-24">

                                        <input
                                            type="text"
                                            inputmode="numeric"
                                            wire:model="predictions.{{ $fixture->id }}.away"
                                            wire:blur="savePrediction({{ $fixture->id }})"
                                            class="w-16 rounded border p-2 text-center"
                                        >

                                        <div class="h-8">
                                            @if (
                                                isset($predictions[$fixture->id]['away']) &&
                                                is_numeric($predictions[$fixture->id]['away']) &&
                                                (int) $predictions[$fixture->id]['away'] >= 10
                                            )
                                                <p class="mt-1 text-xs text-red-600">
                                                    Bist du sicher?
                                                </p>
                                            @endif
                                        </div>

                                    </div>

                                </div>

                            </div>

                        </div>

                    @else

                        <div class="mt-4 border-t pt-4">

                            @if (isset($predictions[$fixture->id]))
                                <div class="mt-3 flex items-center justify-center gap-2">

                                    <div class="w-16 rounded border bg-gray-50 p-2 text-center font-medium">
                                        {{ $predictions[$fixture->id]['home'] }}
                                    </div>

                                    <div class="font-bold text-gray-500">
                                        :
                                    </div>

                                    <div class="w-16 rounded border bg-gray-50 p-2 text-center font-medium">
                                        {{ $predictions[$fixture->id]['away'] }}
                                    </div>

                                </div>
                            @endif

                            <div class="text-center text-sm text-gray-500">
                                Tippen geschlossen.
                            </div>

                        </div>

                    @endif

                </div>

            @endforeach

            <div class="mt-6 flex justify-center">
                <button
                    type="button"
                    onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                    class="rounded border px-4 py-2 text-sm text-black hover:bg-gray-50"
                >
                    ↑ Nach oben
                </button>
            </div>

        </div>

    </div>

</div>