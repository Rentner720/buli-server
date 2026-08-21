<?php

namespace App\Services;

use App\Models\Prediction;

class MatchdayRankingService
{
    public function calculate(int $matchday): array
    {
        $results = Prediction::query()
            ->whereHas('fixture', function ($query) use ($matchday) {
                $query->where('matchday', $matchday);
            })
            ->select('user_id')
            ->selectRaw('SUM(points) as points')
            ->groupBy('user_id')
            ->orderByDesc('points')
            ->orderBy('user_id')
            ->get();

        $ranking = [];

        $position = 0;
        $previousPoints = null;

        foreach ($results as $index => $result) {
            $points = (int) $result->points;

            if ($previousPoints === null || $points < $previousPoints) {
                $position = $index + 1;
            }

            $ranking[] = [
                'user_id' => (int) $result->user_id,
                'points' => $points,
                'position' => $position,
            ];

            $previousPoints = $points;
        }

        return $ranking;
    }
}