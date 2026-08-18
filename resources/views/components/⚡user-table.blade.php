<?php

use App\Models\Fixture;
use App\Models\User;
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

    public function getUsersProperty()
    {
        return User::query()
            ->whereHas('seasons', function ($query) {
                $query->where('season', $this->season);
            })
            ->withSum([
                'predictions as season_points' => function ($query) {
                    $query->whereHas('fixture', function ($fixtureQuery) {
                        $fixtureQuery->where('season', $this->season);
                    });
                },
            ], 'points')
            ->orderByDesc('season_points')
            ->orderBy('name')
            ->get();
    }
};
?>

<div class="w-full p-6">

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold">
                Nutzertabelle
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
                        Nutzer
                    </th>

                    <th class="px-4 py-3 text-center">
                        Punkte
                    </th>
                </tr>
            </thead>

            <tbody>
                @foreach ($this->users as $index => $user)
                    <tr class="border-b last:border-b-0">
                        <td class="px-4 py-3">
                            {{ $index + 1 }}
                        </td>

                        <td class="px-4 py-3 font-medium">
                            {{ $user->name }}
                        </td>

                        <td class="px-4 py-3 text-center font-bold">
                            {{ $user->season_points ?? 0 }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

</div>