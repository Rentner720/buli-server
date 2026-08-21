<?php

use App\Models\Fixture;
use App\Models\UserSettlement;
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

    public function getSettlementsProperty()
    {
        return UserSettlement::query()
            ->where('season', $this->season)
            ->with('user')
            ->get()
            ->sortBy('user.name')
            ->values();
    }

    public function getMatchdaysProperty()
    {
        /*
         * A matchday only appears once it has actually been settled.
         *
         * The settlement data is stored as JSON, so we inspect the
         * existing settlement rows for this season.
         */
        $settlements = UserSettlement::query()
            ->where('season', $this->season)
            ->get(['matchdays']);

        $completedMatchdays = collect();

        foreach ($settlements as $settlement) {
            foreach (array_keys($settlement->matchdays ?? []) as $matchday) {
                $completedMatchdays->push((int) $matchday);
            }
        }

        $completedMatchdays = $completedMatchdays
            ->unique()
            ->sort()
            ->values();

        /*
         * Only return matchdays that actually exist in this season's
         * fixtures and have already been settled.
         */
        return Fixture::query()
            ->where('season', $this->season)
            ->whereIn('matchday', $completedMatchdays)
            ->orderBy('matchday')
            ->pluck('matchday')
            ->unique()
            ->values();
    }

    public function amountToEuros(int|float|null $cents): string
    {
        $cents = (int) ($cents ?? 0);

        return number_format(
            $cents / 100,
            2,
            ',',
            '.'
        ) . ' €';
    }

    public function userMatchdaySettlement(
        UserSettlement $settlement,
        int $matchday
    ): ?array {
        return $settlement->matchdays[(string) $matchday] ?? null;
    }

    public function userTotalCents(UserSettlement $settlement): int
    {
        $total = 0;

        foreach ($settlement->matchdays ?? [] as $matchday) {
            $total += (int) ($matchday['amount'] ?? 0);
        }

        if ($settlement->special_prediction !== null) {
            $total += (int) (
                $settlement->special_prediction['amount'] ?? 0
            );
        }

        return $total;
    }

    public function userSpecialPredictionSettlement(
        UserSettlement $settlement
    ): ?array {
        return $settlement->special_prediction;
    }
};
?>

<div class="min-h-screen bg-gray-50 px-4 py-8 text-gray-900 sm:px-6 lg:px-8">

    <div class="mx-auto w-full max-w-7xl">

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
                    Auszahlungstabelle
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


        @if ($this->matchdays->isEmpty())

            {{-- Empty state --}}
            <div
                class="rounded-2xl border border-gray-300 bg-white
                    px-6 py-12 text-center shadow-sm"
            >

                <div
                    class="mx-auto mb-3 flex h-12 w-12 items-center justify-center
                        rounded-full bg-bundesliga/10 text-xl font-bold
                        text-bundesliga"
                >
                    ?
                </div>

                <p class="font-semibold text-gray-800">
                    Noch keine Abrechnungen für diese Saison.
                </p>

                <p class="mt-1 text-sm text-gray-500">
                    Abgeschlossene Spieltage werden hier automatisch eingetragen.
                </p>

            </div>

        @else

            {{-- Payout table --}}
            <div class="overflow-hidden rounded-2xl border border-gray-300 bg-white shadow-sm">

                <div class="border-b border-gray-300 bg-gray-100 px-5 py-4">

                    <div class="flex items-center gap-3">

                        <img
                            src="{{ asset('images/Bundesliga-logo.png') }}"
                            alt="Bundesliga"
                            class="h-7 w-auto"
                        >

                        <div>

                            <p class="font-medium text-black">
                                Saisonabrechnung
                            </p>

                            <p class="text-xs text-gray-500">
                                Auszahlungen je abgeschlossenem Spieltag
                            </p>

                        </div>

                    </div>

                </div>


                <div class="overflow-x-auto">

                    <table class="w-full min-w-max border-collapse text-sm">

                        <thead>

                            <tr class="border-b border-gray-300 bg-gray-50">

                                {{-- User --}}
                                <th
                                    class="sticky left-0 z-30 min-w-44
                                        border-r border-gray-300 bg-gray-50
                                        px-5 py-4 text-left"
                                >
                                    <span
                                        class="text-xs font-extrabold uppercase
                                            tracking-wider text-gray-500"
                                    >
                                        Nutzer
                                    </span>
                                </th>


                                {{-- Completed matchdays --}}
                                @foreach ($this->matchdays as $matchday)

                                    <th
                                        class="min-w-28 border-r border-gray-200
                                            px-3 py-4 text-center"
                                    >
                                        <span
                                            class="text-xs font-extrabold uppercase
                                                tracking-wider text-gray-500"
                                        >
                                            ST {{ $matchday }}
                                        </span>
                                    </th>

                                @endforeach


                                {{-- Special prediction --}}
                                <th
                                    class="min-w-32 border-r border-gray-200
                                        px-3 py-4 text-center"
                                >
                                    <span
                                        class="text-xs font-extrabold uppercase
                                            tracking-wider text-bundesliga"
                                    >
                                        Sondertipp
                                    </span>
                                </th>


                                {{-- Total --}}
                                <th
                                    class="sticky right-0 z-30 min-w-32
                                        border-l border-gray-300 bg-gray-50
                                        px-5 py-4 text-right
                                        shadow-[-4px_0_8px_rgba(0,0,0,0.08)]"
                                >
                                    <span
                                        class="text-xs font-extrabold uppercase
                                            tracking-wider text-bundesliga"
                                    >
                                        Gesamt
                                    </span>
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                            @foreach ($this->settlements as $settlement)

                                @php
                                    $totalCents = $this->userTotalCents($settlement);
                                @endphp

                                <tr
                                    class="border-b border-gray-200 last:border-b-0
                                        odd:bg-white even:bg-gray-50
                                        hover:bg-bundesliga/5"
                                >

                                    {{-- User --}}
                                    <td
                                        class="sticky left-0 z-20 min-w-44
                                            border-r border-gray-300
                                            bg-white px-5 py-4"
                                    >

                                        <span class="font-bold text-gray-900">
                                            {{ $settlement->user->name }}
                                        </span>

                                    </td>


                                    {{-- Matchdays --}}
                                    @foreach ($this->matchdays as $matchday)

                                        @php
                                            $matchdayData = $this->userMatchdaySettlement(
                                                $settlement,
                                                (int) $matchday
                                            );
                                        @endphp

                                        <td
                                            class="min-w-28 border-r border-gray-200
                                                px-3 py-4 text-center"
                                        >

                                            @if ($matchdayData !== null)

                                                <div class="font-extrabold text-gray-900">
                                                    {{ $this->amountToEuros($matchdayData['amount'] ?? 0) }}
                                                </div>

                                                @if (($matchdayData['position'] ?? null) !== null)

                                                    <div class="mt-1 text-[11px] font-medium text-gray-500">
                                                        {{ $matchdayData['position'] }}. Platz
                                                    </div>

                                                @endif

                                            @else

                                                <span class="text-sm font-medium text-gray-300">
                                                    —
                                                </span>

                                            @endif

                                        </td>

                                    @endforeach


                                    {{-- Special prediction --}}
                                    @php
                                        $specialData = $this->userSpecialPredictionSettlement(
                                            $settlement
                                        );
                                    @endphp

                                    <td
                                        class="min-w-32 border-r border-gray-200
                                            px-3 py-4 text-center"
                                    >

                                        @if ($specialData !== null)

                                            <div class="font-extrabold text-gray-900">
                                                {{ $this->amountToEuros($specialData['amount'] ?? 0) }}
                                            </div>

                                            @if (($specialData['position'] ?? null) !== null)

                                                <div class="mt-1 text-[11px] font-medium text-gray-500">
                                                    {{ $specialData['position'] }}. Platz
                                                </div>

                                            @endif

                                        @else

                                            <span class="text-sm font-medium text-gray-300">
                                                —
                                            </span>

                                        @endif

                                    </td>


                                    {{-- Total --}}
                                    <td
                                        class="sticky right-0 z-20 min-w-32
                                            border-l border-gray-300 bg-white
                                            px-5 py-4 text-right
                                            shadow-[-4px_0_8px_rgba(0,0,0,0.08)]"
                                    >

                                        <span
                                            class="inline-flex min-w-24 items-center justify-center
                                                rounded-lg bg-bundesliga/10 px-3 py-1.5
                                                text-base font-extrabold text-bundesliga"
                                        >
                                            {{ $this->amountToEuros($totalCents) }}
                                        </span>

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            </div>


            {{-- Explanation --}}
            <div
                class="mt-6 rounded-xl border border-gray-200 bg-white
                    p-5 text-sm leading-6 text-gray-600 shadow-sm"
            >

                <p>
                    Die Beträge werden automatisch anhand der jeweils
                    abgeschlossenen Spieltage und der vereinbarten Tippregeln
                    berechnet.
                </p>

                <p class="mt-2">
                    Ein „—“ bedeutet, dass für diesen Nutzer für den jeweiligen
                    Spieltag keine Abrechnung vorliegt.
                </p>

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