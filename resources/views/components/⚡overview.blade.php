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

<div class="min-h-screen p-6">

    <div class="w-full">

        <div class="mb-6 flex items-center justify-center gap-4">

            <button
                wire:click="previousMatchday"
                @disabled($matchday === 1)
                class="rounded border px-4 py-2 disabled:opacity-40"
            >
                ← Vorheriger
            </button>

            <div class="min-w-64 text-center">
                <div class="text-sm text-gray-500">
                    Tippübersicht
                </div>

                <div class="text-2xl font-bold">
                    Spieltag {{ $matchday }}
                </div>

                <div class="text-sm text-gray-500">
                    von {{ $this->maxMatchday }}
                </div>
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

        <div class="overflow-x-auto rounded-lg border bg-white">

            <table class="w-full border-collapse text-sm">

                <thead>
                    <tr class="border-b bg-gray-100">

                        <th class="sticky left-0 z-10 border-r bg-gray-100 px-4 py-3 text-left">
                            Nutzer
                        </th>

                        @foreach ($this->fixtures as $fixture)
                            <th class="border-r px-2 py-2 text-center">
                                <div class="font-semibold">
                                    {{ $fixture->home_team_short }}
                                </div>

                                <div class="text-gray-500">
                                    gegen
                                </div>

                                <div class="font-semibold">
                                    {{ $fixture->away_team_short }}
                                </div>

                                @if ($fixture->home_score !== null && $fixture->away_score !== null)
                                    <div class="mt-2 text-xs font-bold text-black">
                                        Ergebnis: {{ $fixture->home_score }} : {{ $fixture->away_score }}
                                    </div>
                                @else
                                    <div class="mt-2 text-xs text-gray-400">
                                        Nicht gespielt
                                    </div>
                                @endif
                            </th>
                        @endforeach

                        <th class="px-4 py-3 text-center">
                            Insgesamt
                        </th>

                    </tr>
                </thead>

                <tbody>

                    @foreach ($this->users as $user)

                        <tr class="border-b last:border-b-0">

                            <td class="sticky left-0 z-10 border-r bg-white px-4 py-3 font-medium">
                                {{ $user->name }}
                            </td>

                            @foreach ($this->fixtures as $fixture)

                                @php
                                    $prediction = $user->predictions
                                        ->firstWhere('fixture_id', $fixture->id);
                                @endphp

                                <td class="border-r px-2 py-2 text-center whitespace-nowrap">

                                    @if ($prediction)

                                        <div class="font-semibold">
                                            {{ $prediction->home_score }}
                                            :
                                            {{ $prediction->away_score }}
                                        </div>

                                        @if ($fixture->home_score !== null && $fixture->away_score !== null)
                                            <div class="mt-1 text-xs font-medium">
                                                {{ $prediction->points }} pts
                                            </div>
                                        @endif

                                    @else

                                        <span class="text-gray-400">
                                            —
                                        </span>

                                    @endif

                                </td>

                            @endforeach

                            <td class="px-4 py-3 text-center font-bold">
                                {{ $user->predictions
                                    ->whereIn('fixture_id', $this->fixtures->pluck('id'))
                                    ->sum('points') }}
                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    </div>

</div>