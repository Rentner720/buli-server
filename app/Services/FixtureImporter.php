<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Team;
use Illuminate\Support\Carbon;

class FixtureImporter
{
    public function __construct(
        private FootballDataService $footballData,
        private PredictionScoringService $scoring,
    ) {
    }

    public function importCurrentSeason(): int
    {
        $data = $this->footballData->matches();

        $imported = 0;

        foreach ($data['matches'] as $match) {
            $kickoff = Carbon::parse($match['utcDate'])->utc();

            $season = $kickoff->month >= 7
                ? $kickoff->year
                : $kickoff->year - 1;

            $fixture = Fixture::updateOrCreate(
                [
                    'external_id' => (string) $match['id'],
                ],
                [
                    'season' => $season,

                    'matchday' => $match['matchday'],

                    'home_team_id' => Team::updateOrCreate(
                        ['external_id' => $match['homeTeam']['id']],
                        [
                            'name' => $match['homeTeam']['name'],
                            'short_name' => $match['homeTeam']['shortName'],
                            'tla' => $match['homeTeam']['tla'] ?? null,
                            'crest' => $match['homeTeam']['crest'] ?? null,
                        ]
                    )->id,

                    'home_team' => $match['homeTeam']['name'],
                    'home_team_short' => $match['homeTeam']['shortName'],

                    'away_team_id' => Team::updateOrCreate(
                        ['external_id' => $match['awayTeam']['id']],
                        [
                            'name' => $match['awayTeam']['name'],
                            'short_name' => $match['awayTeam']['shortName'],
                            'tla' => $match['awayTeam']['tla'] ?? null,
                            'crest' => $match['awayTeam']['crest'] ?? null,
                        ]
                    )->id,

                    'away_team' => $match['awayTeam']['name'],
                    'away_team_short' => $match['awayTeam']['shortName'],

                    'kickoff_at' => $kickoff,

                    'status' => $match['status'],

                    'home_score' => $match['score']['fullTime']['home'],
                    'away_score' => $match['score']['fullTime']['away'],
                ],
            );

            if (
                $fixture->home_score !== null &&
                $fixture->away_score !== null
            ) {
                foreach ($fixture->predictions as $prediction) {
                    $prediction->update([
                        'points' => $this->scoring->calculate(
                            $prediction->home_score,
                            $prediction->away_score,
                            $fixture->home_score,
                            $fixture->away_score,
                        ),
                    ]);
                }
            }

            $imported++;
        }

        return $imported;
    }
}