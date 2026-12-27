<?php

namespace App\Services;

use App\Models\TablePrediction;
use App\Models\UserSettlement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SpecialPredictionPayoutService
{
    /**
     * Payouts for positions 1-3 in cents.
     */
    private const PRIZES = [
        1 => 1500, // €15.00
        2 => 1000, // €10.00
        3 => 500,  // €5.00
    ];

    public function __construct(
        private LeagueTableService $leagueTable,
    ) {
    }

    /**
     * Calculate the leaderboard for the special prediction.
     *
     * Lower score is better.
     *
     * Users with the same score receive the same position.
     *
     * Example:
     *
     * 10 points -> 1st
     * 10 points -> 1st
     * 15 points -> 3rd
     *
     * @return Collection<int, TablePrediction>
     */
    public function ranking(int $season): Collection
    {
        $actualPositions = $this->actualPositions($season);

        if ($actualPositions->isEmpty()) {
            return collect();
        }

        $predictions = TablePrediction::query()
            ->with([
                'user',
                'positions',
            ])
            ->where('season', $season)
            ->get()
            ->map(function (TablePrediction $prediction) use ($actualPositions) {
                $prediction->score = $this->score(
                    $prediction,
                    $actualPositions
                );

                return $prediction;
            })
            ->sortBy([
                ['score', 'asc'],
                ['user_id', 'asc'],
            ])
            ->values();

        /*
         * Assign competition ranking:
         *
         * 10 -> 1
         * 10 -> 1
         * 15 -> 3
         */
        $position = 0;
        $previousScore = null;

        foreach ($predictions as $index => $prediction) {
            if (
                $previousScore === null ||
                $prediction->score > $previousScore
            ) {
                $position = $index + 1;
            }

            $prediction->position = $position;

            $previousScore = $prediction->score;
        }

        return $predictions;
    }

    /**
     * Calculate the score of one special prediction.
     *
     * The score is the sum of the absolute differences between
     * predicted and actual positions.
     *
     * Lower is better.
     */
    public function score(
        TablePrediction $prediction,
        ?Collection $actualPositions = null
    ): int {
        $actualPositions ??= $this->actualPositions($prediction->season);

        return $prediction->positions->sum(
            function ($position) use ($actualPositions) {
                $actualPosition = $actualPositions->get($position->team_id);

                if ($actualPosition === null) {
                    return 0;
                }

                return abs(
                    $position->position - $actualPosition
                );
            }
        );
    }

    /**
     * Get the actual final/current league positions for a season.
     *
     * @return Collection<int, int>
     */
    public function actualPositions(int $season): Collection
    {
        return $this->leagueTable
            ->currentSeason($season)
            ->mapWithKeys(fn ($row) => [
                $row['team']->id => $row['position'],
            ]);
    }

    /**
     * Calculate and persist the special prediction payout
     * for a completed season.
     *
     * Tied users share the prize money belonging to all
     * positions occupied by that tie.
     *
     * Payouts are rounded DOWN to the next €0.50.
     *
     * @return array<int, int>|null
     */
    public function calculateIfComplete(int $season): ?array
    {
        /*
         * Do not calculate this again once it has already been stored.
         */
        if ($this->isAlreadyProcessed($season)) {
            return $this->getStoredPayouts($season);
        }

        $ranking = $this->ranking($season);

        if ($ranking->isEmpty()) {
            return null;
        }

        $payouts = [];

        /*
         * Work through groups of users with the same score.
         *
         * Because lower score is better, users are already ordered
         * correctly by the ranking() method.
         */
        $index = 0;
        $count = $ranking->count();

        while ($index < $count) {
            $currentPosition = (int) $ranking[$index]->position;
            $currentScore = (int) $ranking[$index]->score;

            /*
             * Collect all users sharing this position/score.
             */
            $tiedUsers = [];

            while (
                $index < $count &&
                (int) $ranking[$index]->score === $currentScore
            ) {
                $tiedUsers[] = $ranking[$index];
                $index++;
            }

            $numberOfUsers = count($tiedUsers);

            /*
             * Determine which prize positions are consumed by the tie.
             *
             * Example:
             *
             * 2 users tied for 1st:
             *
             * €15 + €10 = €25
             *
             * 3 users tied for 1st:
             *
             * €15 + €10 + €5 = €30
             */
            $combinedPrize = 0;

            for (
                $position = $currentPosition;
                $position < $currentPosition + $numberOfUsers;
                $position++
            ) {
                $combinedPrize += self::PRIZES[$position] ?? 0;
            }

            /*
             * If the tie starts outside the paid positions,
             * everyone receives €0.00.
             */
            if ($combinedPrize === 0) {
                foreach ($tiedUsers as $prediction) {
                    $payouts[$prediction->user_id] = 0;
                }

                continue;
            }

            /*
             * Divide equally and ALWAYS round DOWN to the next €0.50.
             *
             * Examples:
             *
             * €5.00 / 3 = €1.666...
             * -> €1.50
             *
             * €1.00 / 3 = €0.333...
             * -> €0.00
             */
            $amount = (int) (
                floor(($combinedPrize / $numberOfUsers) / 50) * 50
            );

            foreach ($tiedUsers as $prediction) {
                $payouts[$prediction->user_id] = $amount;
            }
        }

        DB::transaction(function () use (
            $season,
            $ranking,
            $payouts,
        ) {
            foreach ($ranking as $prediction) {
                $userId = (int) $prediction->user_id;

                $settlement = UserSettlement::firstOrCreate(
                    [
                        'user_id' => $userId,
                        'season' => $season,
                    ],
                    [
                        'matchdays' => [],
                        'special_prediction' => null,
                    ],
                );

                /*
                 * Do not overwrite an existing special prediction settlement.
                 */
                if ($settlement->special_prediction !== null) {
                    continue;
                }

                $settlement->update([
                    'special_prediction' => [
                        'position' => (int) $prediction->position,
                        'points' => (int) $prediction->score,
                        'amount' => $payouts[$userId] ?? 0,
                    ],
                ]);
            }
        });

        return $payouts;
    }

    /**
     * Replace an existing settlement after an admin change.
     */
    public function recalculate(int $season): void
    {
        DB::transaction(function () use ($season) {
            UserSettlement::query()
                ->where('season', $season)
                ->update(['special_prediction' => null]);

            $this->calculateIfComplete($season);
        });
    }

    private function isAlreadyProcessed(int $season): bool
    {
        return UserSettlement::query()
            ->where('season', $season)
            ->get()
            ->contains(
                fn (UserSettlement $settlement) =>
                    $settlement->special_prediction !== null
            );
    }

    /**
     * @return array<int, int>
     */
    private function getStoredPayouts(int $season): array
    {
        $payouts = [];

        $settlements = UserSettlement::query()
            ->where('season', $season)
            ->get();

        foreach ($settlements as $settlement) {
            if ($settlement->special_prediction === null) {
                continue;
            }

            $payouts[$settlement->user_id] = (int) (
                $settlement->special_prediction['amount'] ?? 0
            );
        }

        return $payouts;
    }
}