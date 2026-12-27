<?php

use App\Models\Fixture;
use App\Models\TablePrediction;
use App\Services\SpecialPredictionPayoutService;
use App\Livewire\Concerns\ActsForUser;
use Livewire\Component;

new class extends Component
{
    use ActsForUser;

    public array $teamOrder = [];

    public ?int $selectedPredictionUserId = null;

    public function mount(): void
    {
        $this->sanitizeActingFor();

        if (!$this->isOpen) {
            $this->actingFor = null;
        }

        $this->loadPrediction();

        if (!$this->isOpen) {
            $this->selectedPredictionUserId = auth()->id();
        }
    }

    protected function actingForChanged(): void
    {
        $this->loadPrediction();
    }

    public function getDeadlineProperty()
    {
        return Fixture::query()
            ->where('season', Fixture::currentSeason())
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
            ->where('season', Fixture::currentSeason())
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
            ->sortBy('name')
            ->values();
    }

    public function loadPrediction(): void
    {
        $userId = $this->targetId();
        $season = $this->season;

        if (!$userId || $season === null) {
            return;
        }

        $prediction = TablePrediction::query()
            ->with('positions')
            ->where('user_id', $userId)
            ->where('season', $season)
            ->first();

        if ($prediction) {
            $this->teamOrder = $prediction->positions
                ->sortBy('position')
                ->pluck('team_id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            return;
        }

        $this->teamOrder = $this->teams
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function updatedSelectedPredictionUserId($userId): void
    {
        if ($this->isOpen) {
            return;
        }

        $userId = $userId !== null ? (int) $userId : null;

        $prediction = TablePrediction::query()
            ->with('positions')
            ->where('season', $this->season)
            ->where('user_id', $userId)
            ->first();

        if (!$prediction) {
            $this->selectedPredictionUserId = auth()->id();

            return;
        }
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

    public function getDisplayedTeamOrderProperty(): array
    {
        if ($this->isOpen) {
            return $this->teamOrder;
        }

        $userId = $this->selectedPredictionUserId ?? auth()->id();

        $prediction = TablePrediction::query()
            ->with('positions')
            ->where('season', $this->season)
            ->where('user_id', $userId)
            ->first();

        if (!$prediction) {
            return [];
        }

        return $prediction->positions
            ->sortBy('position')
            ->pluck('team_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function getDisplayedTeamsProperty()
    {
        $teams = $this->teams->keyBy('id');

        return collect($this->displayedTeamOrder)
            ->map(fn ($teamId) => $teams->get($teamId))
            ->filter()
            ->values();
    }

    public function getLeaderboardProperty()
    {
        $season = $this->season;

        if ($season === null) {
            return collect();
        }

        return app(SpecialPredictionPayoutService::class)
            ->ranking($season);
    }

    public function savePrediction(): void
    {
        if (!$this->isOpen) {
            return;
        }

        $userId = $this->targetId();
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
            count(array_unique($teamOrder)) !== count($teamOrder) ||
            collect($teamOrder)->sort()->values()->all() !== $validTeamIds
        ) {
            return;
        }

        $prediction = TablePrediction::firstOrCreate([
            'user_id' => $userId,
            'season' => $season,
        ]);

        $old = $prediction->positions()->orderBy('position')->pluck('team_id')->all();

        $prediction->positions()->delete();

        foreach ($teamOrder as $index => $teamId) {
            $prediction->positions()->create([
                'team_id' => $teamId,
                'position' => $index + 1,
            ]);
        }

        $this->logProxyTable($season, $old, $teamOrder);

        // Tell Alpine that the save was successful.
        $this->dispatch('prediction-saved');
    }
};
?>

<div class="min-h-screen bg-gray-50 px-4 py-8 text-gray-900 sm:px-6 lg:px-8">

    <div class="mx-auto w-full max-w-7xl">

        {{-- Header --}}
        <div class="mb-8 text-center">

            <div class="mb-3 flex items-center justify-center gap-3">

                <img
                    src="{{ asset('images/Bundesliga-logo.png') }}"
                    alt="Bundesliga"
                    class="h-10 w-auto"
                >

                <div class="h-9 w-1 rounded-full bg-bundesliga"></div>

                <h1 class="text-3xl font-bold tracking-tight text-gray-900">
                    Sondertipp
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
                class="mx-auto mb-6 w-full max-w-3xl rounded-xl border border-gray-200
                    bg-white px-4 py-4 text-center shadow-sm"
            >

                @if ($this->isOpen)

                    <p class="text-sm font-semibold text-gray-700">
                        Deine Prognose ist bis zum
                        <span class="font-extrabold text-bundesliga">
                            {{ $this->deadline
                                ->timezone('Europe/Berlin')
                                ->locale('de')
                                ->translatedFormat('D, d.m.Y H:i') }}
                        </span>
                        möglich.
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


        @if ($this->isOpen)
            @include('partials.acting-for')
        @endif

        {{-- Main content --}}
        <div class="relative">

            <div
                class="mx-auto w-full
                    sm:max-w-2xl
                    lg:w-[1100px]
                    lg:max-w-none
                    lg:pl-[150px]"
            >

                <div
                    class="flex flex-col items-center gap-6
                        lg:grid lg:grid-cols-[800px_300px]
                        lg:items-start"
                >

                    {{-- ===================================================== --}}
                    {{-- LEADERBOARD ABOVE WHEN LOCKED                          --}}
                    {{-- ===================================================== --}}

                    @if (!$this->isOpen)

                        <aside
                            class="order-1 w-full overflow-hidden rounded-2xl
                                border border-gray-300 bg-white shadow-sm
                                lg:col-start-2 lg:row-start-1 lg:w-[300px]"
                        >

                            <div class="border-b border-gray-300 bg-gray-50 px-5 py-4">

                                <h2 class="text-lg font-extrabold text-gray-900">
                                    Tabelle
                                </h2>

                                <p class="mt-1 text-xs font-medium text-gray-500">
                                    Aktueller Abstand zur echten Tabelle.
                                </p>

                            </div>

                            @if ($this->leaderboard->isEmpty())

                                <div class="px-5 py-8 text-center">

                                    <p class="text-sm font-semibold text-gray-500">
                                        Noch keine Prognosen gespeichert.
                                    </p>

                                </div>

                            @else

                                <div class="overflow-x-auto p-3">

                                    <table class="w-full min-w-0 text-sm">

                                        <thead>

                                            <tr
                                                class="border-b border-gray-200 text-xs
                                                    font-bold uppercase tracking-wider text-gray-500"
                                            >

                                                <th class="w-8 px-2 py-2 text-left">
                                                    #
                                                </th>

                                                <th class="px-2 py-2 text-left">
                                                    Spieler
                                                </th>

                                                <th class="w-14 px-2 py-2 text-right">
                                                    Diff.
                                                </th>

                                            </tr>

                                        </thead>

                                        <tbody>

                                            @foreach ($this->leaderboard as $index => $prediction)

                                                @php
                                                    $isCurrentUser = $prediction->user_id === auth()->id();

                                                    $rankClass = match ($index) {
                                                        0 => 'text-yellow-500',
                                                        1 => 'text-gray-400',
                                                        2 => 'text-orange-500',
                                                        default => 'text-gray-400',
                                                    };
                                                @endphp

                                                <tr
                                                    class="border-b border-gray-100 last:border-b-0
                                                        {{ $isCurrentUser ? 'bg-bundesliga/5' : '' }}"
                                                >

                                                    <td class="px-2 py-2.5 font-extrabold {{ $rankClass }}">
                                                        {{ $index + 1 }}
                                                    </td>

                                                    <td class="max-w-0 px-2 py-2.5 font-semibold text-gray-900">
                                                        <div class="truncate">
                                                            {{ $prediction->user->name }}
                                                        </div>
                                                    </td>

                                                    <td class="px-2 py-2.5 text-right font-extrabold text-gray-900">
                                                        {{ $prediction->score }}
                                                    </td>

                                                </tr>

                                            @endforeach

                                        </tbody>

                                    </table>

                                </div>

                            @endif

                        </aside>

                    @endif


                    {{-- ===================================================== --}}
                    {{-- PREDICTION / VIEW                                      --}}
                    {{-- ===================================================== --}}

                    <div
                        class="order-2 w-full overflow-hidden rounded-2xl
                            border border-gray-300 bg-white shadow-sm
                            lg:col-start-1 lg:row-start-1"
                    >

                        {{-- Title bar --}}
                        <div
                            class="border-b border-gray-300 bg-gray-50 px-5 py-4"
                        >

                            <div class="flex items-start justify-between gap-4">

                                <div class="min-w-0">

                                    <h2 class="text-lg font-extrabold text-gray-900">
                                        {{ $this->actingForName ? 'Prognose für '.$this->actingForName : 'Deine Prognose' }}
                                        {{ $this->season ?? 2026 }}/{{ substr(($this->season ?? 2026) + 1, -2) }}
                                    </h2>

                                    <p class="mt-1 text-xs font-medium text-gray-500">
                                        @if ($this->isOpen)
                                            Ziehe die Teams in die Reihenfolge, in der sie deiner Meinung nach
                                            am Saisonende stehen werden.
                                        @else
                                            Prognose eines Spielers anzeigen.
                                        @endif
                                    </p>

                                    @if ($this->isOpen)

                                        <p class="mt-2 text-xs font-semibold text-gray-500 sm:hidden">
                                            Halte ein Team ca. eine halbe Sekunde gedrückt und ziehe es anschließend.
                                        </p>

                                    @endif

                                </div>


                                {{-- Prediction selector --}}
                                @if (!$this->isOpen && $this->leaderboard->isNotEmpty())

                                    <div class="shrink-0">

                                        <label
                                            for="prediction-user"
                                            class="sr-only"
                                        >
                                            Prognose auswählen
                                        </label>

                                        <select
                                            id="prediction-user"
                                            wire:model.live="selectedPredictionUserId"
                                            class="max-w-[150px] rounded-lg border border-gray-300
                                                bg-white px-2.5 py-2 text-xs font-bold text-gray-700
                                                shadow-sm focus:border-bundesliga focus:outline-none
                                                focus:ring-2 focus:ring-bundesliga/20
                                                sm:max-w-[200px] sm:px-3 sm:text-sm"
                                        >

                                            @foreach ($this->leaderboard as $prediction)

                                                <option value="{{ $prediction->user_id }}">
                                                    {{ $prediction->user_id === auth()->id()
                                                        ? 'Meine Prognose'
                                                        : $prediction->user->name }}
                                                </option>

                                            @endforeach

                                        </select>

                                    </div>

                                @endif

                            </div>

                        </div>


                        @if ($this->teams->isEmpty())

                            <div class="px-6 py-12 text-center">

                                <p class="font-semibold text-gray-700">
                                    Noch keine Teams verfügbar.
                                </p>

                            </div>

                        @else

                            <div wire:key="sortable-{{ $this->targetId() }}"
                                x-data="{
                                    sortable: null,

                                    init() {
                                        this.$nextTick(() => {
                                            this.initSortable();
                                        });
                                    },

                                    isMobile() {
                                        return window.matchMedia('(max-width: 639px)').matches;
                                    },

                                    initSortable() {
                                        if (!this.isMobile()) {

                                            this.sortable = new Sortable(this.$refs.teamList, {
                                                animation: 150,

                                                disabled: {{ $this->isOpen ? 'false' : 'true' }},

                                                ghostClass: 'bg-bundesliga/5',
                                                chosenClass: 'shadow-md',

                                                scroll: true,
                                                scrollSensitivity: 80,
                                                scrollSpeed: 12,

                                                onStart: () => {
                                                    document.body.classList.add('select-none');
                                                },

                                                onEnd: () => {
                                                    document.body.classList.remove('select-none');

                                                    this.updateRanking();
                                                },

                                                onCancel: () => {
                                                    document.body.classList.remove('select-none');
                                                }
                                            });

                                        } else if ({{ $this->isOpen ? 'true' : 'false' }}) {

                                            this.initMobileDragging();
                                        }
                                    },

                                    updateRanking() {
                                        const order = Array.from(
                                            this.$refs.teamList.children
                                        )
                                            .filter(element => element.dataset.teamId)
                                            .map(element => Number(element.dataset.teamId));

                                        this.$wire.updateTeamOrder(order);

                                        Array.from(
                                            this.$refs.teamList.children
                                        ).forEach((element, index) => {
                                            const position =
                                                element.querySelector('.position-number');

                                            if (position) {
                                                position.textContent = index + 1;
                                            }
                                        });
                                    },

                                    initMobileDragging() {

                                        const list = this.$refs.teamList;

                                        let holdTimer = null;
                                        let selectedElement = null;
                                        let placeholder = null;

                                        let touchStartY = 0;
                                        let currentY = 0;
                                        let offsetY = 0;

                                        let isHolding = false;
                                        let isDragging = false;

                                        let autoScrollAnimation = null;

                                        const HOLD_DURATION = 500;
                                        const MOVE_THRESHOLD = 8;
                                        const SCROLL_EDGE = 90;
                                        const MAX_SCROLL_SPEED = 12;

                                        const clearHoldTimer = () => {
                                            if (holdTimer !== null) {
                                                clearTimeout(holdTimer);
                                                holdTimer = null;
                                            }
                                        };

                                        const stopAutoScroll = () => {
                                            if (autoScrollAnimation !== null) {
                                                cancelAnimationFrame(autoScrollAnimation);
                                                autoScrollAnimation = null;
                                            }
                                        };

                                        const startAutoScroll = (clientY) => {

                                            stopAutoScroll();

                                            const scroll = () => {

                                                if (!isDragging) {
                                                    autoScrollAnimation = null;
                                                    return;
                                                }

                                                let speed = 0;

                                                if (clientY < SCROLL_EDGE) {

                                                    const intensity =
                                                        1 - (clientY / SCROLL_EDGE);

                                                    speed =
                                                        -(MAX_SCROLL_SPEED * intensity);

                                                } else if (
                                                    window.innerHeight - clientY <
                                                    SCROLL_EDGE
                                                ) {

                                                    const distance =
                                                        window.innerHeight - clientY;

                                                    const intensity =
                                                        1 - (distance / SCROLL_EDGE);

                                                    speed =
                                                        MAX_SCROLL_SPEED * intensity;
                                                }

                                                if (speed !== 0) {
                                                    window.scrollBy(0, speed);
                                                }

                                                autoScrollAnimation =
                                                    requestAnimationFrame(scroll);
                                            };

                                            autoScrollAnimation =
                                                requestAnimationFrame(scroll);
                                        };

                                        const updatePositions = () => {

                                            Array.from(list.children)
                                                .filter(element => element.dataset.teamId)
                                                .forEach((element, index) => {

                                                    const position =
                                                        element.querySelector('.position-number');

                                                    if (position) {
                                                        position.textContent = index + 1;
                                                    }

                                                });
                                        };

                                        const movePlaceholder = (clientY) => {

                                            if (!placeholder) {
                                                return;
                                            }

                                            const children = Array.from(list.children)
                                                .filter(element =>
                                                    element !== selectedElement &&
                                                    element !== placeholder &&
                                                    element.dataset.teamId
                                                );

                                            let inserted = false;

                                            for (const child of children) {

                                                const rect =
                                                    child.getBoundingClientRect();

                                                const midpoint =
                                                    rect.top + rect.height / 2;

                                                if (clientY < midpoint) {

                                                    list.insertBefore(
                                                        placeholder,
                                                        child
                                                    );

                                                    inserted = true;
                                                    break;
                                                }
                                            }

                                            if (!inserted) {
                                                list.appendChild(placeholder);
                                            }
                                        };

                                        const finishDrag = () => {

                                            clearHoldTimer();
                                            stopAutoScroll();

                                            if (!selectedElement) {
                                                return;
                                            }

                                            if (isDragging) {

                                                if (placeholder) {
                                                    placeholder.parentNode.insertBefore(
                                                        selectedElement,
                                                        placeholder
                                                    );
                                                }

                                                selectedElement.style.position = '';
                                                selectedElement.style.width = '';
                                                selectedElement.style.left = '';
                                                selectedElement.style.top = '';
                                                selectedElement.style.zIndex = '';
                                                selectedElement.style.transform = '';

                                                selectedElement.classList.remove(
                                                    'ring-2',
                                                    'ring-bundesliga',
                                                    'shadow-lg',
                                                    'relative',
                                                    'z-50',
                                                    'bg-white'
                                                );

                                                if (placeholder) {
                                                    placeholder.remove();
                                                    placeholder = null;
                                                }

                                                isDragging = false;
                                                isHolding = false;

                                                updatePositions();

                                                const order = Array.from(
                                                    list.children
                                                )
                                                    .filter(element =>
                                                        element.dataset.teamId
                                                    )
                                                    .map(element =>
                                                        Number(element.dataset.teamId)
                                                    );

                                                this.$wire.updateTeamOrder(order);

                                            } else {

                                                selectedElement.classList.remove(
                                                    'ring-2',
                                                    'ring-bundesliga',
                                                    'shadow-lg',
                                                    'relative',
                                                    'z-50',
                                                    'bg-white'
                                                );
                                            }

                                            selectedElement = null;
                                            isHolding = false;
                                            isDragging = false;

                                            document.body.classList.remove('select-none');
                                            document.body.style.overflowX = '';
                                        };

                                        const onTouchStart = (event) => {

                                            if (!this.isMobile()) {
                                                return;
                                            }

                                            const element =
                                                event.target.closest('[data-team-id]');

                                            if (!element || !list.contains(element)) {
                                                return;
                                            }

                                            if (event.touches.length !== 1) {
                                                return;
                                            }

                                            if (isDragging) {
                                                return;
                                            }

                                            clearHoldTimer();

                                            selectedElement = element;

                                            touchStartY =
                                                event.touches[0].clientY;

                                            currentY = touchStartY;

                                            isHolding = false;

                                            holdTimer = setTimeout(() => {

                                                if (!selectedElement) {
                                                    return;
                                                }

                                                isHolding = true;

                                                selectedElement.classList.add(
                                                    'ring-2',
                                                    'ring-bundesliga',
                                                    'shadow-lg',
                                                    'relative',
                                                    'z-50',
                                                    'bg-white'
                                                );

                                            }, HOLD_DURATION);
                                        };

                                        const onTouchMove = (event) => {

                                            if (!selectedElement) {
                                                return;
                                            }

                                            if (event.touches.length !== 1) {
                                                clearHoldTimer();
                                                selectedElement = null;
                                                isHolding = false;
                                                return;
                                            }

                                            currentY =
                                                event.touches[0].clientY;

                                            const distance =
                                                Math.abs(
                                                    currentY - touchStartY
                                                );

                                            if (!isHolding && !isDragging) {

                                                if (distance > MOVE_THRESHOLD) {

                                                    clearHoldTimer();

                                                    selectedElement = null;
                                                    isHolding = false;

                                                    return;
                                                }

                                                return;
                                            }

                                            if (isHolding && !isDragging) {

                                                isDragging = true;

                                                document.body.classList.add('select-none');
                                                document.body.style.overflowX = 'hidden';

                                                const rect =
                                                    selectedElement.getBoundingClientRect();

                                                offsetY =
                                                    currentY - rect.top;

                                                placeholder =
                                                    document.createElement('div');

                                                placeholder.style.height =
                                                    `${rect.height}px`;

                                                placeholder.style.width =
                                                    `${rect.width}px`;

                                                placeholder.style.pointerEvents =
                                                    'none';

                                                placeholder.style.visibility =
                                                    'hidden';

                                                list.insertBefore(
                                                    placeholder,
                                                    selectedElement
                                                );

                                                selectedElement.style.position =
                                                    'fixed';

                                                selectedElement.style.width =
                                                    `${rect.width}px`;

                                                selectedElement.style.left =
                                                    `${rect.left}px`;

                                                selectedElement.style.top =
                                                    `${rect.top}px`;

                                                selectedElement.style.zIndex =
                                                    '9999';
                                            }

                                            if (!isDragging) {
                                                return;
                                            }

                                            event.preventDefault();

                                            const top =
                                                currentY - offsetY;

                                            selectedElement.style.top =
                                                `${top}px`;

                                            movePlaceholder(currentY);

                                            startAutoScroll(currentY);
                                        };

                                        const onTouchEnd = () => {

                                            clearHoldTimer();
                                            stopAutoScroll();

                                            if (!selectedElement) {
                                                return;
                                            }

                                            if (!isDragging) {

                                                selectedElement = null;
                                                isHolding = false;

                                                return;
                                            }

                                            finishDrag();
                                        };

                                        const onTouchCancel = () => {

                                            clearHoldTimer();
                                            stopAutoScroll();

                                            if (selectedElement && isDragging) {

                                                if (placeholder) {
                                                    placeholder.remove();
                                                    placeholder = null;
                                                }

                                                selectedElement.style.position = '';
                                                selectedElement.style.width = '';
                                                selectedElement.style.left = '';
                                                selectedElement.style.top = '';
                                                selectedElement.style.zIndex = '';
                                                selectedElement.style.transform = '';

                                                selectedElement.classList.remove(
                                                    'ring-2',
                                                    'ring-bundesliga',
                                                    'shadow-lg',
                                                    'relative',
                                                    'z-50',
                                                    'bg-white'
                                                );
                                            }

                                            selectedElement = null;
                                            isHolding = false;
                                            isDragging = false;

                                            document.body.classList.remove('select-none');
                                            document.body.style.overflowX = '';
                                        };

                                        list.addEventListener(
                                            'touchstart',
                                            onTouchStart,
                                            { passive: true }
                                        );

                                        list.addEventListener(
                                            'touchmove',
                                            onTouchMove,
                                            { passive: false }
                                        );

                                        list.addEventListener(
                                            'touchend',
                                            onTouchEnd,
                                            { passive: true }
                                        );

                                        list.addEventListener(
                                            'touchcancel',
                                            onTouchCancel,
                                            { passive: true }
                                        );
                                    }
                                }"
                            >

                                <div
                                    x-ref="teamList"
                                    class="divide-y divide-gray-200"
                                >

                                    @foreach ($this->displayedTeams as $index => $team)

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
                                                    class="position-number text-lg font-extrabold
                                                        sm:text-xl {{ $positionClass }}"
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

                                                    <div
                                                        class="truncate text-sm font-bold
                                                            text-gray-900 sm:text-base"
                                                    >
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

                                <div
                                    x-data="{ saved: false, timeout: null }"
                                    x-on:prediction-saved.window="
                                        saved = true;

                                        clearTimeout(timeout);

                                        timeout = setTimeout(() => {
                                            saved = false;
                                        }, 3000);
                                    "
                                    class="border-t border-gray-300 bg-gray-50 px-4 py-5 sm:px-5"
                                >

                                    <button
                                        type="button"
                                        wire:click="savePrediction"
                                        wire:loading.attr="disabled"
                                        class="w-full rounded-xl bg-bundesliga px-5 py-3
                                            text-sm font-extrabold text-white shadow-sm
                                            transition hover:opacity-90
                                            focus:outline-none focus:ring-4
                                            focus:ring-bundesliga/20
                                            disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        <span wire:loading.remove wire:target="savePrediction">
                                            Tipp speichern
                                        </span>

                                        <span wire:loading wire:target="savePrediction">
                                            Speichert...
                                        </span>
                                    </button>


                                    {{-- Success message --}}
                                    <div
                                        x-show="saved"
                                        x-transition.opacity.duration.200ms
                                        x-cloak
                                        class="mt-2 text-center text-xs font-bold text-green-600"
                                    >
                                        ✓ Tipp gespeichert!
                                    </div>

                                </div>

                            @endif

                        @endif

                    </div>


                    {{-- ===================================================== --}}
                    {{-- LEADERBOARD BELOW WHEN OPEN                            --}}
                    {{-- ===================================================== --}}

                    @if ($this->isOpen)

                        <aside
                            class="order-3 w-full overflow-hidden rounded-2xl
                                border border-gray-300 bg-white shadow-sm
                                lg:col-start-2 lg:row-start-1 lg:w-[300px]"
                        >

                            <div class="border-b border-gray-300 bg-gray-50 px-5 py-4">

                                <h2 class="text-lg font-extrabold text-gray-900">
                                    Tabelle
                                </h2>

                                <p class="mt-1 text-xs font-medium text-gray-500">
                                    Aktueller Abstand zur echten Tabelle.
                                </p>

                            </div>


                            @if ($this->leaderboard->isEmpty())

                                <div class="px-5 py-8 text-center">

                                    <p class="text-sm font-semibold text-gray-500">
                                        Noch keine Prognosen gespeichert.
                                    </p>

                                </div>

                            @else

                                <div class="overflow-x-auto p-3">

                                    <table class="w-full min-w-0 text-sm">

                                        <thead>

                                            <tr
                                                class="border-b border-gray-200 text-xs
                                                    font-bold uppercase tracking-wider text-gray-500"
                                            >

                                                <th class="w-8 px-2 py-2 text-left">
                                                    #
                                                </th>

                                                <th class="px-2 py-2 text-left">
                                                    Spieler
                                                </th>

                                                <th class="w-14 px-2 py-2 text-right">
                                                    Diff.
                                                </th>

                                            </tr>

                                        </thead>


                                        <tbody>

                                            @foreach ($this->leaderboard as $index => $prediction)

                                                @php
                                                    $isCurrentUser = $prediction->user_id === auth()->id();

                                                    $rankClass = match ($index) {
                                                        0 => 'text-yellow-500',
                                                        1 => 'text-gray-400',
                                                        2 => 'text-orange-500',
                                                        default => 'text-gray-400',
                                                    };
                                                @endphp

                                                <tr
                                                    class="border-b border-gray-100 last:border-b-0
                                                        {{ $isCurrentUser ? 'bg-bundesliga/5' : '' }}"
                                                >

                                                    <td class="px-2 py-2.5 font-extrabold {{ $rankClass }}">
                                                        {{ $index + 1 }}
                                                    </td>

                                                    <td class="max-w-0 px-2 py-2.5 font-semibold text-gray-900">
                                                        <div class="truncate">
                                                            {{ $prediction->user->name }}
                                                        </div>
                                                    </td>

                                                    <td class="px-2 py-2.5 text-right font-extrabold text-gray-900">
                                                        {{ $prediction->score }}
                                                    </td>

                                                </tr>

                                            @endforeach

                                        </tbody>

                                    </table>

                                </div>

                            @endif

                        </aside>

                    @endif

                </div>

            </div>

        </div>

    </div>

</div>