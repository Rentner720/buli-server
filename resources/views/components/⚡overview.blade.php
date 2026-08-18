<?php

use App\Models\Fixture;
use App\Models\User;
use Livewire\Component;

new class extends Component
{
    public int $matchday = 1;

    public function mount(): void
    {
        $this->matchday = Fixture::query()
            ->min('matchday') ?? 1;
    }

    public function getFixturesProperty()
    {
        return Fixture::query()
            ->where('matchday', $this->matchday)
            ->orderBy('kickoff_at')
            ->get();
    }

    public function getUsersProperty()
    {
        $season = $this->fixtures->first()?->kickoff_at?->year;

        if ($season === null) {
            return collect();
        }

        return User::query()
            ->whereHas('seasons', function ($query) use ($season) {
                $query->where('season', $season);
            })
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
        $maxMatchday = Fixture::query()->max('matchday') ?? 1;

        if ($this->matchday < $maxMatchday) {
            $this->matchday++;
        }
    }

    public function getMaxMatchdayProperty(): int
    {
        return Fixture::query()->max('matchday') ?? 1;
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

    <div class="mx-auto w-full max-w-[1600px]">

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


        {{-- Matchday navigation --}}
        <div class="mb-8 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">

            <div class="flex items-center justify-between gap-3">

                <button
                    wire:click="previousMatchday"
                    @disabled($matchday === 1)
                    class="rounded-lg border border-bundesliga/40 bg-bundesliga/10
                        px-4 py-2.5 text-sm font-bold text-bundesliga
                        outline-none transition hover:bg-bundesliga/20
                        disabled:cursor-not-allowed disabled:opacity-40
                        disabled:text-black disabled:bg-white disabled:border-gray-400"
                >
                    ← Vorheriger
                </button>


                {{-- Matchday selector --}}
                <select
                    wire:model.live="matchday"
                    class="rounded-lg border border-bundesliga/40 bg-bundesliga/10
                        px-4 py-2.5 text-sm font-bold text-bundesliga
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
                        px-4 py-2.5 text-sm font-bold text-bundesliga
                        outline-none transition hover:bg-bundesliga/20
                        disabled:cursor-not-allowed disabled:opacity-40
                        disabled:text-black disabled:bg-white disabled:border-gray-400"
                >
                    Nächster →
                </button>

            </div>

        </div>


        {{-- Prediction table --}}
        <div class="overflow-hidden rounded-2xl border border-gray-300 bg-white shadow-sm">

            <div class="overflow-x-auto">

                <table class="w-full min-w-max border-collapse text-sm">

                    {{-- Header --}}
                    <thead>

                        <tr class="border-b border-gray-300 bg-gray-100">

                            {{-- User --}}
                            <th
                                class="sticky left-0 z-20 min-w-40 border-r border-gray-300
                                    bg-gray-100 px-5 py-4 text-left"
                            >
                                <span class="text-xs font-extrabold uppercase tracking-wider text-gray-600">
                                    Nutzer
                                </span>
                            </th>


                            {{-- Fixtures --}}
                            @foreach ($this->fixtures as $fixture)

                                <th
                                    class="min-w-32 border-r border-gray-300 px-3 py-4 text-center"
                                >

                                    <div class="font-bold text-gray-900">
                                        {{ $fixture->home_team_short }}
                                    </div>

                                    <div class="my-0.5 text-xs font-medium text-bundesliga">
                                        gegen
                                    </div>

                                    <div class="font-bold text-gray-900">
                                        {{ $fixture->away_team_short }}
                                    </div>


                                    {{-- Actual result --}}
                                    @if ($fixture->home_score !== null && $fixture->away_score !== null)

                                        <div
                                            class="mx-auto mt-3 inline-flex rounded-md
                                                bg-bundesliga/10 px-2.5 py-1
                                                text-xs font-extrabold text-bundesliga"
                                        >
                                            {{ $fixture->home_score }}
                                            :
                                            {{ $fixture->away_score }}
                                        </div>

                                    @else

                                        <div class="mt-3 text-xs font-medium text-gray-500">
                                            Nicht gespielt
                                        </div>

                                    @endif

                                </th>

                            @endforeach


                            {{-- Total --}}
                            <th
                                class="sticky right-0 z-20 min-w-28
                                    bg-gray-100 px-5 py-4 text-center"
                            >
                                <span class="text-xs font-extrabold uppercase tracking-wider text-bundesliga">
                                    Insgesamt
                                </span>
                            </th>

                        </tr>

                    </thead>


                    {{-- Body --}}
                    <tbody>

                        @foreach ($this->users as $user)

                            @php
                                $rowTotal = $user->predictions
                                    ->whereIn('fixture_id', $this->fixtures->pluck('id'))
                                    ->sum('points');
                            @endphp

                            <tr
                                class="border-b border-gray-200 last:border-b-0
                                    odd:bg-white even:bg-gray-50
                                    hover:bg-bundesliga/5"
                            >

                                {{-- User --}}
                                <td
                                    class="sticky left-0 z-10 border-r border-gray-300
                                        bg-white px-5 py-4 font-bold text-gray-900"
                                >
                                    {{ $user->name }}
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
                                        class="border-r border-gray-200 px-3 py-4 text-center"
                                    >

                                        @if (!$prediction)

                                            {{-- No prediction --}}
                                            <span class="text-lg font-medium text-gray-400">
                                                —
                                            </span>

                                        @elseif ($isOwnPrediction || $isLocked)

                                            {{-- Visible prediction --}}
                                            <div class="text-base font-extrabold text-gray-900">
                                                {{ $prediction->home_score }}
                                                <span class="text-gray-500">:</span>
                                                {{ $prediction->away_score }}
                                            </div>

                                            {{-- Points --}}
                                            @if ($hasResult)

                                                <div
                                                    class="mt-1 inline-flex rounded-full
                                                        bg-bundesliga/10 px-2 py-0.5
                                                        text-xs font-bold text-bundesliga"
                                                >
                                                    {{ $prediction->points }} pts
                                                </div>

                                            @endif

                                        @else

                                            {{-- Other user's prediction, but match hasn't started --}}
                                            <span class="text-sm font-semibold text-gray-500">
                                                Verborgen
                                            </span>

                                        @endif

                                    </td>

                                @endforeach


                                {{-- Total --}}
                                <td
                                    class="sticky right-0 z-10 border-l border-gray-300
                                        px-5 py-4 text-center"
                                >
                                    <span
                                        class="inline-flex min-w-12 items-center justify-center
                                            rounded-lg bg-bundesliga/20 px-3 py-1.5
                                            text-base font-extrabold text-bundesliga"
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