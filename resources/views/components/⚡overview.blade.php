<?php

use App\Models\Fixture;
use App\Models\User;
use App\Services\FixtureImporter;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

new class extends Component
{
    public int $matchday = 1;

    public function mount(): void
    {
        // $this->matchday = Fixture::query()
        //     ->min('matchday') ?? 1;

        $this->matchday = $this->determineMatchday();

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

        logger()->info('Football data active viewer heartbeat overview', [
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

    public function getFixturesProperty()
    {
        return Fixture::query()
            ->where('season', Fixture::currentSeason())
            ->where('matchday', $this->matchday)
            ->with(['homeTeam', 'awayTeam'])
            ->orderBy('kickoff_at')
            ->get();
    }

    public function getUsersProperty()
    {
        $season = $this->fixtures->first()?->season;

        if ($season === null) {
            return collect();
        }

        return User::query()
            ->whereHas('seasons', function ($query) use ($season) {
                $query->where('season', $season);
            })
            ->with([
                'predictions' => function ($query) {
                    $query->whereIn(
                        'fixture_id',
                        $this->fixtures->pluck('id')
                    );
                },
            ])
            ->orderBy('name')
            ->get();
    }

    public function previousMatchday(): void
    {
        if ($this->matchday > 1) {
            $this->matchday--;
        }
    }

    public function nextMatchday(): void
    {
        $maxMatchday = Fixture::query()
            ->where('season', Fixture::currentSeason())->max('matchday') ?? 1;

        if ($this->matchday < $maxMatchday) {
            $this->matchday++;
        }
    }

    public function getMaxMatchdayProperty(): int
    {
        return Fixture::query()
            ->where('season', Fixture::currentSeason())->max('matchday') ?? 1;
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

    private function determineMatchday(): int
    {
        $now = now();

        $next = Fixture::query()
            ->where('season', Fixture::currentSeason())
            ->where('kickoff_at', '>=', $now)
            ->orderBy('kickoff_at')
            ->first();

        $previous = Fixture::query()
            ->where('season', Fixture::currentSeason())
            ->where('kickoff_at', '<', $now)
            ->orderByDesc('kickoff_at')
            ->first();

        // Next game is close enough, or the season hasn't started yet
        if ($next && (! $previous || $next->kickoff_at <= $now->copy()->addDays(2))) {
            return (int) $next->matchday;
        }

        // Otherwise stay on the last played matchday
        return (int) ($previous?->matchday ?? 1);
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

    <div class="mx-auto w-full max-w-[1600px]">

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

        </div>


        {{-- Prediction table --}}
        <div class="overflow-hidden rounded-2xl border border-gray-300 bg-white shadow-sm">

            <div class="overflow-hidden rounded-2xl border border-gray-300 bg-white shadow-sm">

                <div class="overflow-x-auto">

                    <table class="w-full min-w-max border-collapse text-sm">

                        <thead>

                            <tr class="border-b border-gray-300 bg-gray-100">

                                {{-- User --}}
                                <th
                                    class="sticky left-0 z-20 min-w-24 border-r border-gray-300
                                        bg-gray-100 px-2 py-3 text-left
                                        sm:min-w-40 sm:px-5 sm:py-4"
                                >
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-black sm:text-xs">
                                        Nutzer
                                    </span>
                                </th>


                                {{-- Fixtures --}}
                                @foreach ($this->fixtures as $fixture)

                                    @php
                                        $isLive = in_array(
                                            $fixture->status,
                                            ['IN_PLAY', 'PAUSED'],
                                            true
                                        );
                                    @endphp

                                    <th
                                        class="min-w-[58px] border-r border-gray-300
                                            px-1 py-2 text-center
                                            sm:min-w-32 sm:px-3 sm:py-4"
                                    >

                                        {{-- Mobile --}}
                                        <div class="sm:hidden">

                                            <div class="text-[10px] font-extrabold leading-tight text-gray-900">
                                                {{ $fixture->homeTeam?->tla ?? $fixture->homeTeam->short_name }}
                                            </div>

                                            <div class="my-0.5 text-[8px] font-medium text-bundesliga">
                                                vs.
                                            </div>

                                            <div class="text-[10px] font-extrabold leading-tight text-gray-900">
                                                {{ $fixture->awayTeam?->tla ?? $fixture->awayTeam->short_name }}
                                            </div>

                                        </div>


                                        {{-- Desktop --}}
                                        <div class="hidden sm:block">

                                            <div class="font-bold text-gray-900">
                                                {{ $fixture->homeTeam->short_name }}
                                            </div>

                                            <div class="my-0.5 text-xs font-medium text-bundesliga">
                                                gegen
                                            </div>

                                            <div class="font-bold text-gray-900">
                                                {{ $fixture->awayTeam->short_name }}
                                            </div>

                                        </div>


                                        {{-- Actual result --}}
                                        @if ($fixture->home_score !== null && $fixture->away_score !== null)

                                            <div
                                                class="mx-auto mt-2 inline-flex rounded-md
                                                    bg-bundesliga/10 px-1.5 py-0.5
                                                    text-[9px] font-extrabold
                                                    sm:mt-3 sm:px-2.5 sm:py-1 sm:text-xs
                                                    {{ $isLive
                                                        ? 'text-red-600'
                                                        : 'text-gray-900' }}"
                                            >
                                                {{ $fixture->home_score }}:{{ $fixture->away_score }}
                                            </div>

                                        @else

                                            <div class="mt-2 text-[9px] font-medium text-gray-500 sm:mt-3 sm:text-xs">
                                                —
                                            </div>

                                        @endif

                                    </th>

                                @endforeach


                                {{-- Total --}}
                                <th
                                    class="sticky right-0 z-30 min-w-[52px]
                                        border-l border-gray-300 bg-gray-100
                                        px-1 py-3 text-center
                                        shadow-[-4px_0_8px_rgba(0,0,0,0.08)]
                                        sm:min-w-28 sm:border-l-0 sm:px-5 sm:py-4
                                        sm:shadow-none"
                                >
                                    <span class="text-[9px] font-extrabold uppercase tracking-wider text-bundesliga sm:text-xs">
                                        <span class="sm:hidden">Pkt.</span>
                                        <span class="hidden sm:inline">Insgesamt</span>
                                    </span>
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                            @foreach ($this->users as $user)

                                @php
                                    $rowTotal = $user->predictions
                                        ->whereIn(
                                            'fixture_id',
                                            $this->fixtures->pluck('id')
                                        )
                                        ->sum('points');
                                @endphp

                                <tr
                                    class="border-b border-gray-200 last:border-b-0
                                        odd:bg-white even:bg-gray-50
                                        hover:bg-bundesliga/5"
                                >

                                    {{-- User --}}
                                    <td
                                        class="sticky left-0 z-20 min-w-24 max-w-24
                                            overflow-hidden border-r border-gray-300
                                            bg-white px-2 py-3 font-bold text-gray-900
                                            sm:min-w-40 sm:max-w-none sm:px-5 sm:py-4"
                                    >
                                        <span class="block truncate text-xs sm:text-sm">
                                            {{ $user->name }}
                                        </span>
                                    </td>


                                    {{-- Predictions --}}
                                    @foreach ($this->fixtures as $fixture)

                                        @php
                                            $prediction = $user->predictions
                                                ->firstWhere('fixture_id', $fixture->id);

                                            $hasResult =
                                                $fixture->home_score !== null &&
                                                $fixture->away_score !== null;

                                            $isOwnPrediction = $user->id === auth()->id();

                                            $isLocked = $fixture->kickoff_at->isPast();
                                        @endphp

                                        <td
                                            class="min-w-[58px] border-r border-gray-200
                                                px-1 py-3 text-center
                                                sm:min-w-32 sm:px-3 sm:py-4"
                                        >

                                            @if (!$prediction)

                                                <span
                                                    title="Kein Tipp abgegeben"
                                                    class="text-sm font-medium text-gray-300 sm:text-lg"
                                                >
                                                    —
                                                </span>

                                            @elseif ($isOwnPrediction || $isLocked)

                                                <div class="text-xs font-extrabold text-gray-900 sm:text-base">
                                                    {{ $prediction->home_score }}

                                                    <span class="text-gray-500">
                                                        :
                                                    </span>

                                                    {{ $prediction->away_score }}
                                                </div>

                                                @if ($hasResult)

                                                    <div
                                                        class="mt-1 inline-flex rounded-full
                                                            bg-bundesliga/10 px-1.5 py-0.5
                                                            text-[8px] font-bold text-bundesliga
                                                            sm:px-2 sm:py-0.5 sm:text-xs"
                                                    >
                                                        {{ $prediction->points }}

                                                        <span class="hidden sm:inline ml-0.5">
                                                            pts
                                                        </span>
                                                    </div>

                                                @endif

                                            @else

                                                <span
                                                    title="Tipp verborgen"
                                                    class="text-xs font-semibold text-gray-500 sm:hidden"
                                                >
                                                    🔒
                                                </span>

                                                <span
                                                    title="Tipp verborgen"
                                                    class="hidden text-sm font-semibold text-gray-500 sm:inline"
                                                >
                                                    Verborgen
                                                </span>

                                            @endif

                                        </td>

                                    @endforeach


                                    {{-- Total --}}
                                    <td
                                        class="sticky right-0 z-20 min-w-[52px]
                                            border-l border-gray-300 bg-white
                                            px-1 py-3 text-center
                                            shadow-[-4px_0_8px_rgba(0,0,0,0.08)]
                                            sm:min-w-28 sm:px-5 sm:py-4
                                            sm:shadow-none"
                                    >
                                        <span
                                            class="inline-flex min-w-8 items-center justify-center
                                                rounded-lg bg-bundesliga/20 px-1.5 py-1
                                                text-xs font-extrabold text-bundesliga
                                                sm:min-w-12 sm:px-3 sm:py-1.5 sm:text-base"
                                        >
                                            {{ $rowTotal }}
                                        </span>
                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            </div>

        </div>


        {{-- Empty state --}}
        @if ($this->users->isEmpty())

            <div
                class="mt-6 rounded-xl border border-gray-300 bg-white
                    px-6 py-10 text-center shadow-sm"
            >

                <div
                    class="mx-auto mb-3 flex h-12 w-12 items-center justify-center
                        rounded-full bg-bundesliga/10 text-xl font-bold text-bundesliga"
                >
                    ?
                </div>

                <p class="font-semibold text-gray-800">
                    Noch keine Nutzer für diesen Spieltag.
                </p>

            </div>

        @endif

    </div>

</div>