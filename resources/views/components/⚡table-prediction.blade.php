<?php

use App\Models\Fixture;
use App\Models\UserSeason;
use Livewire\Component;

new class extends Component
{
    public array $teamOrder = [];

    public function mount(): void
    {
        $this->loadPrediction();
    }

    public function getDeadlineProperty()
    {
        return Fixture::query()
            ->where('matchday', 5)
            ->orderBy('kickoff_at')
            ->value('kickoff_at');
    }

    public function getIsOpenProperty(): bool
    {
        if (!$this->deadline) {
            return false;
        }

        return now()->lt($this->deadline);
    }

    public function getSeasonProperty(): ?int
    {
        return Fixture::query()
            ->where('matchday', 5)
            ->orderBy('kickoff_at')
            ->value('season');
    }

    public function getTeamsProperty()
    {
        $season = $this->season;

        if ($season === null) {
            return collect();
        }

        return Fixture::query()
            ->where('season', $season)
            ->whereNotNull('home_team_id')
            ->whereNotNull('away_team_id')
            ->with(['homeTeam', 'awayTeam'])
            ->get()
            ->flatMap(fn ($fixture) => [
                $fixture->homeTeam,
                $fixture->awayTeam,
            ])
            ->filter()
            ->unique('id')
            ->sortBy('short_name')
            ->values();
    }

    public function loadPrediction(): void
    {
        $userId = auth()->id();
        $season = $this->season;

        if (!$userId || $season === null) {
            return;
        }

        /*
         * Persistence will be added once the dedicated
         * table-prediction database structure exists.
         */
        $this->teamOrder = $this->teams
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function updateTeamOrder(array $teamIds): void
    {
        if (!$this->isOpen) {
            return;
        }

        $validTeamIds = $this->teams
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();

        $newOrder = collect($teamIds)
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if (
            count($newOrder) !== count($validTeamIds) ||
            count(array_unique($newOrder)) !== count($newOrder) ||
            collect($newOrder)->sort()->values()->all() !== $validTeamIds
        ) {
            return;
        }

        $this->teamOrder = $newOrder;
    }

    public function getOrderedTeamsProperty()
    {
        $teams = $this->teams->keyBy('id');

        return collect($this->teamOrder)
            ->map(fn ($teamId) => $teams->get($teamId))
            ->filter()
            ->values();
    }

    public function savePrediction(): void
    {
        if (!$this->isOpen) {
            return;
        }

        $userId = auth()->id();
        $season = $this->season;

        if (!$userId || $season === null) {
            return;
        }

        $validTeamIds = $this->teams
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();

        $teamOrder = collect($this->teamOrder)
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if (
            count($teamOrder) !== count($validTeamIds) ||
            collect($teamOrder)->sort()->values()->all() !== $validTeamIds
        ) {
            return;
        }

        UserSeason::firstOrCreate([
            'user_id' => $userId,
            'season' => $season,
        ]);

        /*
         * Persistence will be added once the dedicated
         * table-prediction database structure exists.
         */
    }
};
?>


<div class="min-h-screen bg-gray-50 px-4 py-8 text-gray-900 sm:px-6 lg:px-8">

    <div class="mx-auto w-full max-w-3xl">

        {{-- Header --}}
        <div class="mb-8 text-center">

            <div class="mb-3 flex items-center justify-center gap-3">

                <img
                    src="{{ asset('images/Bundesliga-logo.svg') }}"
                    alt="Bundesliga"
                    class="h-10 w-auto"
                >

                <div class="h-9 w-1 rounded-full bg-bundesliga"></div>

                <h1 class="text-3xl font-bold tracking-tight text-gray-900">
                    Deine Ligatabelle
                </h1>

            </div>

            <p class="text-base font-medium text-gray-600">
                Bundesliga
                {{ $this->season ?? 2026 }}/{{ substr(($this->season ?? 2026) + 1, -2) }}
            </p>

        </div>


        {{-- Deadline --}}
        @if ($this->deadline)

            <div
                class="mb-6 rounded-xl border border-gray-200 bg-white
                    px-4 py-4 text-center shadow-sm"
            >

                @if ($this->isOpen)

                    <p class="text-sm font-semibold text-gray-700">
                        Deine Prognose ist bis zum
                        <span class="font-extrabold text-bundesliga">
                            {{ $this->deadline
                                ->timezone('Europe/Berlin')
                                ->format('D, d.m.Y H:i') }}
                        </span>
                        möglich.
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        Die Prognose muss vor Beginn des 5. Spieltags abgegeben werden.
                    </p>

                @else

                    <p class="text-sm font-extrabold text-gray-800">
                        Die Prognose ist geschlossen.
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        Der 5. Spieltag hat bereits begonnen.
                    </p>

                @endif

            </div>

        @endif


        {{-- Prediction table --}}
        <div class="overflow-hidden rounded-2xl border border-gray-300 bg-white shadow-sm">

            <div class="border-b border-gray-300 bg-gray-50 px-5 py-4">

                <h2 class="text-lg font-extrabold text-gray-900">
                    Bundesliga
                    {{ $this->season ?? 2026 }}/{{ substr(($this->season ?? 2026) + 1, -2) }}
                </h2>

                <p class="mt-1 text-xs font-medium text-gray-500">
                    Ziehe die Teams in die Reihenfolge, in der sie deiner Meinung nach
                    am Saisonende stehen werden.
                </p>

            </div>


            @if ($this->teams->isEmpty())

                <div class="px-6 py-12 text-center">

                    <p class="font-semibold text-gray-700">
                        Noch keine Teams verfügbar.
                    </p>

                </div>

            @else

                <div
                    x-data
                    x-init="
                        new Sortable($refs.teamList, {
                            animation: 150,
                            disabled: {{ $this->isOpen ? 'false' : 'true' }},
                            ghostClass: 'bg-bundesliga/5',
                            chosenClass: 'shadow-md',

                            onEnd: function () {
                                const order = Array.from(
                                    $refs.teamList.children
                                ).map(
                                    element => Number(element.dataset.teamId)
                                );

                                $wire.updateTeamOrder(order);

                                Array.from(
                                    $refs.teamList.children
                                ).forEach((element, index) => {
                                    const position =
                                        element.querySelector('.position-number');

                                    if (position) {
                                        position.textContent = index + 1;
                                    }
                                });
                            }
                        });
                    "
                >

                    <div
                        x-ref="teamList"
                        class="divide-y divide-gray-200"
                    >

                        @foreach ($this->orderedTeams as $index => $team)

                            <div
                                wire:key="table-prediction-team-{{ $team->id }}"
                                data-team-id="{{ $team->id }}"
                                class="group flex items-center gap-3
                                    px-4 py-3 transition
                                    sm:gap-4 sm:px-6 sm:py-4
                                    {{ $this->isOpen
                                        ? 'cursor-grab active:cursor-grabbing'
                                        : '' }}"
                            >


                                {{-- Position --}}
                                <div class="w-8 shrink-0 text-center">

                                    @php
                                        $position = $index + 1;

                                        $positionClass = match (true) {
                                            $position <= 4 => 'text-blue-600',
                                            $position === 5 => 'text-green-600',
                                            $position === 6 => 'text-orange-500',
                                            $position === 16 => 'text-red-400',
                                            $position >= 17 => 'text-red-800',
                                            default => 'text-gray-800',
                                        };
                                    @endphp

                                    <span
                                        class="position-number text-lg font-extrabold sm:text-xl {{ $positionClass }}"
                                    >
                                        {{ $position }}
                                    </span>

                                </div>


                                {{-- Team --}}
                                <div class="flex min-w-0 flex-1 items-center gap-3">

                                    @if ($team->crest)

                                        <img
                                            src="{{ $team->crest }}"
                                            alt="{{ $team->name }}"
                                            class="h-8 w-8 shrink-0 object-contain sm:h-9 sm:w-9"
                                        >

                                    @endif

                                    <div class="min-w-0">

                                        <div class="truncate text-sm font-bold text-gray-900 sm:text-base">
                                            {{ $team->name }}
                                        </div>

                                    </div>

                                </div>


                                {{-- Drag indicator --}}
                                @if ($this->isOpen)

                                    <div
                                        class="shrink-0 text-gray-300 transition
                                            group-hover:text-bundesliga"
                                        title="Zum Verschieben ziehen"
                                        aria-hidden="true"
                                    >
                                        <svg
                                            class="h-5 w-5"
                                            viewBox="0 0 20 20"
                                            fill="currentColor"
                                            aria-hidden="true"
                                        >
                                            <circle cx="6" cy="4" r="1.5" />
                                            <circle cx="6" cy="10" r="1.5" />
                                            <circle cx="6" cy="16" r="1.5" />

                                            <circle cx="14" cy="4" r="1.5" />
                                            <circle cx="14" cy="10" r="1.5" />
                                            <circle cx="14" cy="16" r="1.5" />
                                        </svg>
                                    </div>

                                @endif

                            </div>

                        @endforeach

                    </div>

                </div>


                {{-- Save --}}
                @if ($this->isOpen)

                    <div class="border-t border-gray-300 bg-gray-50 px-5 py-5">

                        <button
                            type="button"
                            wire:click="savePrediction"
                            class="w-full rounded-xl bg-bundesliga px-5 py-3
                                text-sm font-extrabold text-white shadow-sm
                                transition hover:opacity-90
                                focus:outline-none focus:ring-4
                                focus:ring-bundesliga/20"
                        >
                            Ligatabelle speichern
                        </button>

                    </div>

                @endif

            @endif

        </div>

    </div>

</div>