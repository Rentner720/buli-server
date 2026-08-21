<?php

namespace App\Services;

class MatchdayPayoutCalculator
{
    /**
     * Maximum payout for one matchday: €15.00.
     */
    private const MAX_PAYOUT_CENTS = 1500;

    /**
     * Payouts for positions 1-5 in cents.
     */
    private const PRIZES = [
        1 => 500,
        2 => 400,
        3 => 300,
        4 => 200,
        5 => 100,
    ];

    /**
     * Calculate the payouts for a ranking.
     *
     * Tied users share the prize money belonging to all positions
     * occupied by that tie.
     *
     * Example:
     *
     * Two users tied for 1st:
     *
     * (500 + 400) / 2 = 450 cents
     *
     * Each receives €4.50.
     *
     * @param array<int, array{
     *     user_id: int,
     *     points: int,
     *     position: int
     * }> $ranking
     *
     * @return array<int, int>
     *
     * Returns:
     *
     * [
     *     user_id => amount_in_cents,
     * ]
     */
    public function calculate(array $ranking): array
    {
        $payouts = [];

        $totalPaid = 0;

        $index = 0;
        $count = count($ranking);

        while ($index < $count) {
            $currentPosition = $ranking[$index]['position'];

            /*
             * Collect all users sharing this position.
             */
            $tiedUsers = [];

            while (
                $index < $count
                && $ranking[$index]['position'] === $currentPosition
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
             * 3 users tied for 2nd:
             *
             * position 2 -> €4
             * position 3 -> €3
             * position 4 -> €2
             *
             * total = €9
             *
             * each receives €3.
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
             * If this tie is completely outside the paid positions,
             * everyone receives €0.00.
             */
            if ($combinedPrize === 0) {
                foreach ($tiedUsers as $user) {
                    $payouts[$user['user_id']] = 0;
                }

                continue;
            }

            /*
            * Divide the combined prize equally.
            *
            * All amounts are stored in cents.
            *
            * The result is ALWAYS rounded DOWN to the next €0.50.
            *
            * Examples:
            *
            * €1.00 / 3 = €0.333...
            * => €0.00
            *
            * €2.00 / 3 = €0.666...
            * => €0.50
            *
            * €3.00 / 3 = €1.00
            * => €1.00
            */
            $amount = (int) (
                floor(($combinedPrize / $numberOfUsers) / 50) * 50
            );

            foreach ($tiedUsers as $user) {
                /*
                 * Never allow the total payout to exceed €15.00.
                 */
                $remaining = self::MAX_PAYOUT_CENTS - $totalPaid;

                if ($remaining <= 0) {
                    $payouts[$user['user_id']] = 0;
                    continue;
                }

                $userAmount = min($amount, $remaining);

                /*
                 * Keep every payout at a €0.50 increment.
                 */
                $userAmount = (int) (floor($userAmount / 50) * 50);

                $payouts[$user['user_id']] = $userAmount;

                $totalPaid += $userAmount;
            }
        }

        return $payouts;
    }
}