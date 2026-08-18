<?php

use App\Models\Fixture;
use App\Services\LeagueTableService;
use Livewire\Component;

new class extends Component
{
    public int $season = 2026;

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

<div class="w-full p-6">

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">

        <div>
            <h1 class="text-3xl font-bold">
                Bundesliga Tabelle
            </h1>
        </div>

        <div>
            <label for="season" class="mr-2 text-sm font-medium">
                Saison
            </label>

            <select
                id="season"
                wire:model.live="season"
                class="rounded border px-3 py-2"
            >
                @foreach ($this->seasons as $availableSeason)
                    <option value="{{ $availableSeason }}">
                        {{ $availableSeason }}/{{ substr($availableSeason + 1, -2) }}
                    </option>
                @endforeach
            </select>
        </div>

    </div>

    <div class="overflow-x-auto rounded-lg border bg-white">

        <table class="w-full border-collapse text-sm">

            <thead>
                <tr class="border-b bg-gray-50">

                    <th class="px-4 py-3 text-left">
                        #
                    </th>

                    <th class="px-4 py-3 text-left">
                        Klub
                    </th>

                    <th class="px-3 py-3 text-center">
                        Spiele
                    </th>

                    <th class="px-3 py-3 text-center">
                        Siege
                    </th>

                    <th class="px-3 py-3 text-center">
                        Unentschieden
                    </th>

                    <th class="px-3 py-3 text-center">
                        Niederlagen
                    </th>

                    <th class="px-3 py-3 text-center">
                        Tore
                    </th>

                    <th class="px-3 py-3 text-center">
                        Gegentore
                    </th>

                    <th class="px-3 py-3 text-center">
                        Tordifferenz
                    </th>

                    <th class="px-4 py-3 text-center">
                        Punkte
                    </th>

                </tr>
            </thead>

            <tbody>

                @foreach ($this->standings as $team)

                    <tr class="border-b last:border-b-0">

                        <td class="px-4 py-3 font-medium">
                            {{ $team['position'] }}
                        </td>

                        <td class="px-4 py-3 font-medium">
                            {{ $team['team']->short_name }}
                        </td>

                        <td class="px-3 py-3 text-center">
                            {{ $team['played'] }}
                        </td>

                        <td class="px-3 py-3 text-center">
                            {{ $team['won'] }}
                        </td>

                        <td class="px-3 py-3 text-center">
                            {{ $team['drawn'] }}
                        </td>

                        <td class="px-3 py-3 text-center">
                            {{ $team['lost'] }}
                        </td>

                        <td class="px-3 py-3 text-center">
                            {{ $team['goals_for'] }}
                        </td>

                        <td class="px-3 py-3 text-center">
                            {{ $team['goals_against'] }}
                        </td>

                        <td class="px-3 py-3 text-center">
                            {{ $team['goal_difference'] > 0 ? '+' : '' }}{{ $team['goal_difference'] }}
                        </td>

                        <td class="px-4 py-3 text-center font-bold">
                            {{ $team['points'] }}
                        </td>

                    </tr>

                @endforeach

            </tbody>

        </table>

    </div>

</div>