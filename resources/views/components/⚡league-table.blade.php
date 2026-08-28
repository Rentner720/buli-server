<?php

use App\Models\Fixture;
use App\Services\LeagueTableService;
use Livewire\Component;

new class extends Component
{
    public int $season = 2026;

    public function mount(): void
    {
        $this->season = Fixture::query()
            ->orderByDesc('season')
            ->value('season') ?? 2026;
    }

    public function getSeasonsProperty()
    {
        return Fixture::query()
            ->select('season')
            ->distinct()
            ->orderByDesc('season')
            ->pluck('season');
    }

    public function getStandingsProperty()
    {
        return app(LeagueTableService::class)
            ->currentSeason($this->season);
    }
};
?>

<div class="min-h-screen bg-gray-50 px-3 py-5 text-gray-900 sm:px-6 sm:py-8 lg:px-8">

    <div class="mx-auto w-full max-w-7xl">

        {{-- Page header --}}
        <div class="mb-5 text-center sm:mb-8">

            <div class="mb-2 flex items-center justify-center gap-2 sm:mb-3 sm:gap-3">

                <img
                    src="{{ asset('images/Bundesliga-logo.png') }}"
                    alt="Bundesliga"
                    class="h-8 w-auto sm:h-10"
                >

                <div class="h-7 w-1 rounded-full bg-bundesliga sm:h-9"></div>

                <h1 class="text-2xl font-bold tracking-tight text-gray-900 sm:text-3xl">
                    Bundesliga Tabelle
                </h1>

            </div>

            <p class="text-sm font-medium text-gray-600 sm:text-base">
                Bundesliga
                {{ $season }}/{{ substr($season + 1, -2) }}
            </p>

        </div>


        {{-- Season selector --}}
        <div class="mb-5 flex justify-center sm:mb-8">

            <div
                class="flex h-10 items-center gap-2 rounded-xl border
                    border-gray-200 bg-white px-3 shadow-sm sm:h-11 sm:gap-3 sm:px-4"
            >

                <label
                    for="season"
                    class="text-xs font-bold text-gray-600 sm:text-sm"
                >
                    Saison
                </label>

                <select
                    id="season"
                    wire:model.live="season"
                    class="h-8 rounded-lg border border-bundesliga/40
                        bg-bundesliga/10 px-2 pr-7 text-xs font-bold
                        text-bundesliga outline-none transition
                        hover:bg-bundesliga/20
                        focus:border-bundesliga
                        focus:ring-2 focus:ring-bundesliga/30
                        sm:h-9 sm:px-3 sm:pr-8 sm:text-sm"
                >

                    @foreach ($this->seasons as $availableSeason)

                        <option value="{{ $availableSeason }}">
                            {{ $availableSeason }}/{{ substr($availableSeason + 1, -2) }}
                        </option>

                    @endforeach

                </select>

            </div>

        </div>


        {{-- League table --}}
        <div
            class="overflow-hidden rounded-xl border border-gray-300
                bg-white shadow-sm sm:rounded-2xl"
        >

            {{-- Table header --}}
            <div
                class="border-b border-gray-300 bg-gray-100
                    px-3 py-3 sm:px-6 sm:py-4"
            >

                <div class="flex items-center gap-2 sm:gap-3">

                    <img
                        src="{{ asset('images/Bundesliga-logo.png') }}"
                        alt="Bundesliga"
                        class="h-6 w-auto sm:h-7"
                    >

                    <div>

                        <p class="text-sm font-medium text-black sm:text-base">
                            Ligatabelle
                        </p>

                    </div>

                </div>

            </div>


            {{-- Table --}}
            <div class="overflow-x-auto">

                <table class="w-full border-collapse text-xs sm:text-sm">

                    <thead>

                        <tr
                            class="border-b border-gray-300 bg-gray-50
                                text-[10px] font-extrabold uppercase
                                tracking-wider text-gray-500 sm:text-xs"
                        >

                            <th class="w-9 px-2 py-2.5 text-left sm:w-16 sm:px-5 sm:py-4">
                                #
                            </th>

                            <th class="min-w-20 px-2 py-2.5 text-left sm:min-w-48 sm:px-5 sm:py-4">
                                Klub
                            </th>

                            <th class="w-10 px-1 py-2.5 text-center sm:w-20 sm:px-3 sm:py-4">
                                Sp.
                            </th>

                            <th class="w-10 px-1 py-2.5 text-center sm:w-20 sm:px-3 sm:py-4">
                                S
                            </th>

                            <th class="w-10 px-1 py-2.5 text-center sm:w-20 sm:px-3 sm:py-4">
                                U
                            </th>

                            <th class="w-10 px-1 py-2.5 text-center sm:w-20 sm:px-3 sm:py-4">
                                N
                            </th>

                            <th class="w-10 px-1 py-2.5 text-center sm:w-20 sm:px-3 sm:py-4">
                                T
                            </th>

                            <th class="w-10 px-1 py-2.5 text-center sm:w-20 sm:px-3 sm:py-4">
                                GT
                            </th>

                            <th class="w-11 px-1 py-2.5 text-center sm:w-24 sm:px-3 sm:py-4">
                                TD
                            </th>

                            <th class="w-12 px-2 py-2.5 text-center text-bundesliga sm:w-24 sm:px-5 sm:py-4">
                                Pkt.
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        @forelse ($this->standings as $team)

                            @php
                                $position = $team['position'];

                                $positionClass = match (true) {
                                    $position <= 4 => 'text-blue-600',
                                    $position === 5 => 'text-green-600',
                                    $position === 6 => 'text-orange-500',
                                    $position === 16 => 'text-red-400',
                                    $position >= 17 => 'text-red-800',
                                    default => 'text-gray-800',
                                };

                                $rowClass = match (true) {
                                    $position <= 4 => 'bg-blue-100',
                                    $position === 5 => 'bg-green-100',
                                    $position === 6 => 'bg-orange-100',
                                    $position === 16 => 'bg-red-100',
                                    $position >= 17 => 'bg-red-200',
                                    default => $position % 2 === 0
                                        ? 'bg-white'
                                        : 'bg-gray-50',
                                };
                            @endphp

                            <tr
                                class="border-b border-gray-200 last:border-b-0
                                    {{ $rowClass }}
                                    transition hover:bg-bundesliga/5"
                            >

                                {{-- Position --}}
                                <td class="px-2 py-2 sm:px-5 sm:py-4">

                                    <span
                                        class="inline-flex h-6 min-w-6 items-center
                                            justify-center rounded-md
                                            text-xs font-extrabold
                                            {{ $positionClass }}
                                            sm:h-8 sm:min-w-8 sm:rounded-lg sm:text-sm"
                                    >
                                        {{ $position }}
                                    </span>

                                </td>


                                {{-- Club --}}
                                <td class="px-2 py-2 sm:px-5 sm:py-4">

                                    <div class="flex items-center gap-1 sm:gap-2">

                                        {{-- Crest --}}
                                        @if ($team['team']?->crest)
                                            <img
                                                src="{{ $team['team']->crest }}"
                                                alt="{{ $team['team']->name }}"
                                                class="hidden h-5 w-5 shrink-0 object-contain sm:block"
                                            >
                                        @endif

                                        {{-- Short name on mobile --}}
                                        <span class="whitespace-nowrap font-bold text-gray-900 sm:hidden">
                                            {{ $team['team']->short_name }}
                                        </span>

                                        {{-- Full name on desktop --}}
                                        <span class="hidden whitespace-nowrap font-bold text-gray-900 sm:inline">
                                            {{ $team['team']->name }}
                                        </span>

                                        @if ($team['team']->league_winner)
                                            <img
                                                src="{{ asset('images/Bundesliga-Trophy.png') }}"
                                                alt="Bundesliga Meister"
                                                title="Bundesliga Meister"
                                                class="h-4 w-auto pl-0.5 sm:h-6 sm:pl-2"
                                            >
                                        @endif

                                        @if ($team['team']->cup_winner)
                                            <img
                                                src="{{ asset('images/DFB-Pokal-Trophy.png') }}"
                                                alt="DFB-Pokal Sieger"
                                                title="DFB-Pokal Sieger"
                                                class="h-4 w-auto pl-0.5 sm:h-6 sm:pl-2"
                                            >
                                        @endif

                                    </div>

                                </td>


                                {{-- Played --}}
                                <td class="px-1 py-2 text-center font-semibold text-gray-700 sm:px-3 sm:py-4">
                                    {{ $team['played'] }}
                                </td>


                                {{-- Won --}}
                                <td class="px-1 py-2 text-center font-semibold text-gray-700 sm:px-3 sm:py-4">
                                    {{ $team['won'] }}
                                </td>


                                {{-- Drawn --}}
                                <td class="px-1 py-2 text-center font-semibold text-gray-700 sm:px-3 sm:py-4">
                                    {{ $team['drawn'] }}
                                </td>


                                {{-- Lost --}}
                                <td class="px-1 py-2 text-center font-semibold text-gray-700 sm:px-3 sm:py-4">
                                    {{ $team['lost'] }}
                                </td>


                                {{-- Goals for --}}
                                <td class="px-1 py-2 text-center font-semibold text-gray-700 sm:px-3 sm:py-4">
                                    {{ $team['goals_for'] }}
                                </td>


                                {{-- Goals against --}}
                                <td class="px-1 py-2 text-center font-semibold text-gray-700 sm:px-3 sm:py-4">
                                    {{ $team['goals_against'] }}
                                </td>


                                {{-- Goal difference --}}
                                <td class="px-1 py-2 text-center font-bold text-gray-800 sm:px-3 sm:py-4">
                                    {{ $team['goal_difference'] > 0 ? '+' : '' }}{{ $team['goal_difference'] }}
                                </td>


                                {{-- Points --}}
                                <td class="px-2 py-2 text-center sm:px-5 sm:py-4">

                                    <span
                                        class="inline-flex min-w-10 items-center
                                            justify-center rounded-md
                                            bg-bundesliga/10 px-1.5 py-1
                                            text-xs font-extrabold
                                            text-bundesliga
                                            sm:min-w-16 sm:rounded-lg sm:px-3 sm:py-1.5 sm:text-base"
                                    >
                                        {{ $team['points'] }}
                                    </span>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="10"
                                    class="px-4 py-10 text-center sm:px-6 sm:py-12"
                                >

                                    <div
                                        class="mx-auto mb-3 flex h-10 w-10
                                            items-center justify-center
                                            rounded-full bg-bundesliga/10
                                            text-lg font-bold text-bundesliga sm:h-12 sm:w-12 sm:text-xl"
                                    >
                                        ?
                                    </div>

                                    <p class="font-semibold text-gray-800">
                                        Keine Tabellendaten für diese Saison.
                                    </p>

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>


        {{-- Legend --}}
        <div class="mt-4 flex flex-wrap justify-center gap-x-4 gap-y-1.5
            text-[10px] font-medium text-gray-500 sm:mt-5 sm:gap-x-6 sm:gap-y-2 sm:text-xs">

            <div class="flex items-center gap-1.5 sm:gap-2">
                <span class="h-2 w-2 rounded-full bg-blue-600 sm:h-2.5 sm:w-2.5"></span>
                Champions League
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2">
                <span class="h-2 w-2 rounded-full bg-green-600 sm:h-2.5 sm:w-2.5"></span>
                Europa League
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2">
                <span class="h-2 w-2 rounded-full bg-orange-500 sm:h-2.5 sm:w-2.5"></span>
                Conference League
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2">
                <span class="h-2 w-2 rounded-full bg-red-400 sm:h-2.5 sm:w-2.5"></span>
                Relegation
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2">
                <span class="h-2 w-2 rounded-full bg-red-800 sm:h-2.5 sm:w-2.5"></span>
                Abstieg
            </div>

        </div>


        {{-- Back to top --}}
        <div class="flex justify-center pt-5 pb-3 sm:pt-6 sm:pb-4">

            <button
                type="button"
                onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                class="rounded-lg border border-gray-300 bg-white
                    px-4 py-2 text-xs font-semibold text-gray-600
                    shadow-sm transition
                    hover:border-bundesliga
                    hover:bg-bundesliga/5
                    hover:text-bundesliga
                    sm:px-5 sm:py-2.5 sm:text-sm"
            >
                ↑ Nach oben
            </button>

        </div>

    </div>

</div>