<?php

use App\Models\Fixture;
use App\Models\Setting;
use App\Models\User;
use Livewire\Component;

new class extends Component
{
    public int $season = 2026;

    public function mount(): void
    {
        $this->season = (int) (
            Fixture::query()
                ->orderByDesc('season')
                ->value('season')
            ?? 2026
        );
    }

    public function getSeasonsProperty()
    {
        return Fixture::query()
            ->select('season')
            ->distinct()
            ->orderByDesc('season')
            ->pluck('season');
    }

    public function getHiddenProperty(): bool
    {
        return Setting::userTableHidden($this->season);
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

<div class="min-h-screen bg-gray-50 px-4 py-8 text-gray-900 sm:px-6 lg:px-8">

    <div class="mx-auto w-full max-w-4xl">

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
                    Nutzertabelle
                </h1>

            </div>

            <p class="text-base font-medium text-gray-600">
                Bundesliga
                {{ $season }}/{{ substr($season + 1, -2) }}
            </p>

        </div>


        {{-- Season selector --}}
        <div class="mb-6 flex justify-center">

            <div
                class="flex h-11 items-center gap-3 rounded-xl border border-gray-200
                    bg-white px-4 shadow-sm"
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
                    class="h-9 rounded-lg border border-bundesliga/40 bg-bundesliga/10
                        px-3 pr-8 text-sm font-bold text-bundesliga
                        outline-none transition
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


        @if ($this->hidden && auth()->user()->can('admin'))
            <p class="mb-4 text-center text-sm font-semibold text-gray-600">Für Nutzer ausgeblendet, nur Admins sehen diese Tabelle.</p>
        @endif

        @if ($this->hidden && !auth()->user()->can('admin'))
            <p class="rounded-2xl border border-gray-300 bg-white px-6 py-12 text-center font-semibold text-gray-800 shadow-sm">
                Die Nutzertabelle ist bis zur Siegerehrung ausgeblendet.
            </p>
        @else
        {{-- User table --}}
        <div class="overflow-hidden rounded-2xl border border-gray-300 bg-white shadow-sm">

            {{-- Table header --}}
            <div class="border-b border-gray-300 bg-gray-100 px-5 py-4">

                <div class="flex items-center gap-3">

                    <img
                        src="{{ asset('images/Bundesliga-logo.png') }}"
                        alt="Bundesliga"
                        class="h-7 w-auto"
                    >

                    <div>

                        <p class="font-medium text-black">
                            Gesamtwertung
                        </p>

                    </div>

                </div>

            </div>


            {{-- Table --}}
            <div class="overflow-x-auto">

                <table class="w-full border-collapse text-sm">

                    <thead>

                        <tr class="border-b border-gray-300 bg-gray-50">

                            <th class="w-20 px-5 py-4 text-left">

                                <span
                                    class="text-xs font-extrabold uppercase
                                        tracking-wider text-gray-500"
                                >
                                    #
                                </span>

                            </th>

                            <th class="px-5 py-4 text-left">

                                <span
                                    class="text-xs font-extrabold uppercase
                                        tracking-wider text-gray-500"
                                >
                                    Nutzer
                                </span>

                            </th>

                            <th class="w-32 px-5 py-4 pr-8 text-right">

                                <span
                                    class="text-xs font-extrabold uppercase
                                        tracking-wider text-bundesliga"
                                >
                                    Punkte
                                </span>

                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        @forelse ($this->users as $index => $user)

                            @php
                                $position = $index + 1;

                                $positionClass = match ($position) {
                                    1 => 'bg-yellow-50',
                                    2 => 'bg-gray-50',
                                    3 => 'bg-orange-50',
                                    default => $index % 2 === 0
                                        ? 'bg-white'
                                        : 'bg-gray-50',
                                };

                                $positionNumberClass = match ($position) {
                                    1 => 'text-yellow-600',
                                    2 => 'text-gray-500',
                                    3 => 'text-orange-600',
                                    default => 'text-gray-700',
                                };
                            @endphp

                            <tr
                                class="border-b border-gray-200 last:border-b-0
                                    {{ $positionClass }}
                                    transition hover:bg-bundesliga/5"
                            >

                                {{-- Position --}}
                                <td class="px-5 py-4">

                                    <span
                                        class="inline-flex h-8 min-w-8 items-center justify-center
                                            rounded-lg text-sm font-extrabold
                                            {{ $positionNumberClass }}"
                                    >
                                        {{ $position }}
                                    </span>

                                </td>


                                {{-- User --}}
                                <td class="px-5 py-4">

                                    <div class="flex items-center gap-2">

                                        <span class="font-bold text-gray-900">
                                            {{ $user->name }}
                                        </span>

                                        @if ($user->winner)

                                            <img
                                                src="{{ asset('images/Trophy.png') }}"
                                                alt="Sieger"
                                                title="Sieger"
                                                class="pl-2 h-5 w-auto"
                                            >

                                        @endif

                                    </div>

                                </td>


                                {{-- Points --}}
                                <td class="px-5 py-4 text-right">

                                    <span
                                        class="inline-flex min-w-16 items-center justify-center
                                            rounded-lg bg-bundesliga/10 px-3 py-1.5
                                            text-base font-extrabold text-bundesliga"
                                    >
                                        {{ $user->season_points ?? 0 }}
                                    </span>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="3"
                                    class="px-6 py-12 text-center"
                                >

                                    <div
                                        class="mx-auto mb-3 flex h-12 w-12 items-center
                                            justify-center rounded-full
                                            bg-bundesliga/10 text-xl font-bold
                                            text-bundesliga"
                                    >
                                        ?
                                    </div>

                                    <p class="font-semibold text-gray-800">
                                        Noch keine Nutzer für diese Saison.
                                    </p>

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>


        @endif

        {{-- Back to top --}}
        <div class="flex justify-center pt-6 pb-4">

            <button
                type="button"
                onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                class="rounded-lg border border-gray-300 bg-white px-5 py-2.5
                    text-sm font-semibold text-gray-600 shadow-sm transition
                    hover:border-bundesliga hover:bg-bundesliga/5
                    hover:text-bundesliga"
            >
                ↑ Nach oben
            </button>

        </div>

    </div>

</div>