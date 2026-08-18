<?php

namespace App\Services;

class PredictionScoringService
{
    public function calculate(
        int $predictedHome,
        int $predictedAway,
        int $actualHome,
        int $actualAway,
    ): int {
        // Exact result
        if (
            $predictedHome === $actualHome &&
            $predictedAway === $actualAway
        ) {
            return 3;
        }

        // Correct outcome
        $predictedOutcome = $this->outcome($predictedHome, $predictedAway);
        $actualOutcome = $this->outcome($actualHome, $actualAway);

        if ($predictedOutcome === $actualOutcome) {
            // Draws do not receive the 2-point goal-difference bonus.
            if ($actualOutcome === 'draw') {
                return 1;
            }

            $predictedDifference = $predictedHome - $predictedAway;
            $actualDifference = $actualHome - $actualAway;

            if ($predictedDifference === $actualDifference) {
                return 2;
            }

            return 1;
        }

        return 0;
    }

    private function outcome(int $home, int $away): string
    {
        return match (true) {
            $home > $away => 'home',
            $home < $away => 'away',
            default => 'draw',
        };
    }
}