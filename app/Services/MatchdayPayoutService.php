<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\User;
use App\Models\UserSettlement;
use Illuminate\Support\Facades\DB;

class MatchdayPayoutService
{
    public function __construct(
        private MatchdayRankingService $ranking,
        private MatchdayPayoutCalculator $calculator,
        private SpecialPredictionPayoutService $specialPrediction,
    ) {
    }

    /**
     * Calculate and persist the payout for a matchday if all fixtures
     * have finished.
     *
     * If this is the final matchday of the season, the special prediction
     * payout is also calculated.
     *
     * Returns null when the matchday is not complete.
     *
     * @return array<int, int>|null
     */
    public function calculateIfComplete(int $matchday, int $season, bool $overwrite = false): ?array
    {
        $fixtures = Fixture::query()
            ->where('matchday', $matchday)
            ->where('season', $season)
            ->get();

        if ($fixtures->isEmpty()) {
            return null;
        }

        if (!$fixtures->every(
            fn (Fixture $fixture) =>
                strtoupper($fixture->status) === 'FINISHED'
        )) {
            return null;
        }

        /*
         * Calculate the normal matchday ranking.
         */
        $ranking = $this->ranking->calculate($matchday, $season);

        /*
         * Calculate the normal matchday payouts.
         */
        $payouts = $this->calculator->calculate($ranking);

        /*
         * Get all users who are participating in this season.
         *
         * A participant is a user who has submitted at least one
         * prediction for a fixture in this season.
         */
        $participants = User::query()
            ->whereHas('predictions.fixture', function ($query) use ($season) {
                $query->where('season', $season);
            })
            ->get();

        /*
         * When recalculating, users who already have a settlement must be
         * updated too, even if they no longer have any prediction.
         */
        if ($overwrite) {
            $participants = $participants
                ->merge(User::query()
                    ->whereHas('settlements', fn ($query) => $query->where('season', $season))
                    ->get())
                ->unique('id');
        }

        $rankingByUser = collect($ranking)
            ->keyBy('user_id');

        DB::transaction(function () use (
            $participants,
            $season,
            $matchday,
            $rankingByUser,
            $payouts,
            $overwrite,
        ) {
            foreach ($participants as $user) {
                $userId = (int) $user->id;

                $rankingEntry = $rankingByUser->get($userId);

                $matchdaySettlement = [
                    'position' => $rankingEntry['position'] ?? null,
                    'points' => $rankingEntry['points'] ?? 0,
                    'amount' => $payouts[$userId] ?? 0,
                ];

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

                $matchdays = $settlement->matchdays ?? [];

                /*
                 * Stored matchdays are only replaced after an admin change.
                 */
                if (!$overwrite && array_key_exists((string) $matchday, $matchdays)) {
                    continue;
                }

                $matchdays[(string) $matchday] = $matchdaySettlement;

                $settlement->update([
                    'matchdays' => $matchdays,
                ]);
            }
        });

        /*
         * The special prediction is only settled after the final
         * matchday of this season has finished.
         */
        $finalMatchday = (int) (
            Fixture::query()
                ->where('season', $season)
                ->max('matchday')
            ?? 0
        );

        if ($matchday === $finalMatchday) {
            $this->specialPrediction->calculateIfComplete($season);
        }

        return $payouts;
    }
}