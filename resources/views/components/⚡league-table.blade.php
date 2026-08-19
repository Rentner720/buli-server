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

<div class="min-h-screen bg-gray-50 px-4 py-8 text-gray-900 sm:px-6 lg:px-8">

    <div class="mx-auto w-full max-w-7xl">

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
                    Bundesliga Tabelle
                </h1>

            </div>

            <p class="text-base font-medium text-gray-600">
                Bundesliga
                {{ $season }}/{{ substr($season + 1, -2) }}
            </p>

        </div>


        {{-- Season selector --}}
        <div class="mb-8 flex justify-center">

            <div
                class="flex h-11 items-center gap-3 rounded-xl border
                    border-gray-200 bg-white px-4 shadow-sm"
            >

                <label
                    for="season"
                    class="text-sm font-bold text-gray-600"
                >
                    Saison
                </label>

                <select
                    id="season"
                    wire:model.live="season"
                    class="h-9 rounded-lg border border-bundesliga/40
                        bg-bundesliga/10 px-3 pr-8 text-sm font-bold
                        text-bundesliga outline-none transition
                        hover:bg-bundesliga/20
                        focus:border-bundesliga
                        focus:ring-2 focus:ring-bundesliga/30"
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
            class="overflow-hidden rounded-2xl border border-gray-300
                bg-white shadow-sm"
        >

            {{-- Table header --}}
            <div
                class="border-b border-gray-300 bg-gray-100
                    px-5 py-4 sm:px-6"
            >

                <div class="flex items-center gap-3">

                    <img
                        src="{{ asset('images/Bundesliga-logo.svg') }}"
                        alt="Bundesliga"
                        class="h-7 w-auto"
                    >

                    <div>

                        <p class="font-medium text-black">
                            Ligatabelle
                        </p>

                    </div>

                </div>

            </div>


            {{-- Table --}}
            <div class="overflow-x-auto">

                <table class="w-full border-collapse text-sm">

                    <thead>

                        <tr
                            class="border-b border-gray-300 bg-gray-50
                                text-xs font-extrabold uppercase
                                tracking-wider text-gray-500"
                        >

                            <th class="w-16 px-5 py-4 text-left">
                                #
                            </th>

                            <th class="min-w-48 px-5 py-4 text-left">
                                Klub
                            </th>

                            <th class="w-20 px-3 py-4 text-center">
                                Sp.
                            </th>

                            <th class="w-20 px-3 py-4 text-center">
                                S
                            </th>

                            <th class="w-20 px-3 py-4 text-center">
                                U
                            </th>

                            <th class="w-20 px-3 py-4 text-center">
                                N
                            </th>

                            <th class="w-20 px-3 py-4 text-center">
                                T
                            </th>

                            <th class="w-20 px-3 py-4 text-center">
                                GT
                            </th>

                            <th class="w-24 px-3 py-4 text-center">
                                TD
                            </th>

                            <th class="w-24 px-5 py-4 text-center text-bundesliga">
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
                                    $position === 1 => 'bg-yellow-50',
                                    $position === 2 => 'bg-gray-50',
                                    $position === 3 => 'bg-orange-50',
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
                                <td class="px-5 py-4">

                                    <span
                                        class="inline-flex h-8 min-w-8 items-center
                                            justify-center rounded-lg
                                            text-sm font-extrabold
                                            {{ $positionClass }}"
                                    >
                                        {{ $position }}
                                    </span>

                                </td>


                                {{-- Club --}}
                                <td class="px-5 py-4">

                                    <span class="font-bold text-gray-900">
                                        {{ $team['team']->short_name }}
                                    </span>

                                </td>


                                {{-- Played --}}
                                <td class="px-3 py-4 text-center font-semibold text-gray-700">
                                    {{ $team['played'] }}
                                </td>


                                {{-- Won --}}
                                <td class="px-3 py-4 text-center font-semibold text-gray-700">
                                    {{ $team['won'] }}
                                </td>


                                {{-- Drawn --}}
                                <td class="px-3 py-4 text-center font-semibold text-gray-700">
                                    {{ $team['drawn'] }}
                                </td>


                                {{-- Lost --}}
                                <td class="px-3 py-4 text-center font-semibold text-gray-700">
                                    {{ $team['lost'] }}
                                </td>


                                {{-- Goals for --}}
                                <td class="px-3 py-4 text-center font-semibold text-gray-700">
                                    {{ $team['goals_for'] }}
                                </td>


                                {{-- Goals against --}}
                                <td class="px-3 py-4 text-center font-semibold text-gray-700">
                                    {{ $team['goals_against'] }}
                                </td>


                                {{-- Goal difference --}}
                                <td class="px-3 py-4 text-center font-bold text-gray-800">

                                    {{ $team['goal_difference'] > 0 ? '+' : '' }}{{ $team['goal_difference'] }}

                                </td>


                                {{-- Points --}}
                                <td class="px-5 py-4 text-center">

                                    <span
                                        class="inline-flex min-w-16 items-center
                                            justify-center rounded-lg
                                            bg-bundesliga/10 px-3 py-1.5
                                            text-base font-extrabold
                                            text-bundesliga"
                                    >
                                        {{ $team['points'] }}
                                    </span>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="10"
                                    class="px-6 py-12 text-center"
                                >

                                    <div
                                        class="mx-auto mb-3 flex h-12 w-12
                                            items-center justify-center
                                            rounded-full bg-bundesliga/10
                                            text-xl font-bold text-bundesliga"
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
        <div class="mt-5 flex flex-wrap justify-center gap-x-6 gap-y-2 text-xs font-medium text-gray-500">

            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-blue-600"></span>
                Champions League
            </div>

            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-green-600"></span>
                Europa League
            </div>

            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-orange-500"></span>
                Conference League
            </div>

            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-red-400"></span>
                Relegation
            </div>

            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-red-800"></span>
                Abstieg
            </div>

        </div>


        {{-- Back to top --}}
        <div class="flex justify-center pt-6 pb-4">

            <button
                type="button"
                onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                class="rounded-lg border border-gray-300 bg-white
                    px-5 py-2.5 text-sm font-semibold text-gray-600
                    shadow-sm transition
                    hover:border-bundesliga
                    hover:bg-bundesliga/5
                    hover:text-bundesliga"
            >
                ↑ Nach oben
            </button>

        </div>

    </div>

</div>