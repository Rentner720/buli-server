<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Team;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class FixtureImporter
{
    private const REFRESH_CACHE_KEY = 'football_data_fixture_refresh';

    private const ACTIVE_VIEWERS_CACHE_KEY = 'football-data-active-viewers';

    private const REFRESH_INTERVAL_SECONDS = 60;

    public function __construct(
        private FootballDataService $footballData,
        private PredictionScoringService $scoring,
    ) {
    }

    /**
     * Refresh fixtures only when:
     *
     * - at least one user is currently viewing the page,
     * - a match is currently within its expected playing window,
     *   or the database still says a match is live,
     * - and the application has not refreshed within the last 60 seconds.
     *
     * Returns the number of imported fixtures when a refresh was performed,
     * or 0 when no refresh was necessary.
     */
    public function importIfDue(): int
    {
        /*
         * Nobody is currently viewing the page.
         *
         * There is no reason to contact football-data.org when nobody
         * is looking at the live scores.
         */
        if (!Cache::has(self::ACTIVE_VIEWERS_CACHE_KEY)) {
            return 0;
        }

        /*
         * Don't contact the API when there is no match that could
         * currently need an update.
         */
        if (!$this->shouldRefresh()) {
            return 0;
        }

        /*
         * Cache::add() is atomic.
         *
         * If multiple users poll at the same time, only one request
         * can acquire this key and call the external API.
         */
        if (!Cache::add(
            self::REFRESH_CACHE_KEY,
            true,
            now()->addSeconds(self::REFRESH_INTERVAL_SECONDS)
        )) {
            return 0;
        }

        return $this->importCurrentSeason();
    }

    /**
     * Determine whether the football-data.org API should be contacted.
     *
     * Normally we refresh from kickoff until 105 minutes afterwards.
     * This covers:
     *
     * - 90 minutes of football
     * - approximately 15 minutes of half-time
     * - some additional time for delays/injury time
     *
     * If a fixture is still marked IN_PLAY or PAUSED after that window,
     * we continue refreshing until the API eventually marks it finished.
     */
    private function shouldRefresh(): bool
    {
        $now = now();

        /*
         * Normal match window:
         *
         * kickoff -> 105 minutes after kickoff
         */
        $recentMatch = Fixture::query()
            ->whereBetween('kickoff_at', [
                $now->copy()->subMinutes(105),
                $now,
            ])
            ->whereIn('status', [
                'SCHEDULED',
                'TIMED',
                'IN_PLAY',
                'PAUSED',
            ])
            ->exists();

        if ($recentMatch) {
            return true;
        }

        /*
         * A match can run longer than 105 minutes because of:
         *
         * - delays
         * - extended half-time
         * - stoppage time
         * - other interruptions
         *
         * If our database still says it is live, keep polling.
         */
        return Fixture::query()
            ->whereIn('status', [
                'IN_PLAY',
                'PAUSED',
            ])
            ->exists();
    }

    private function importCurrentSeason(): int
    {
        $data = $this->footballData->matches();

        $imported = 0;

        foreach ($data['matches'] as $match) {
            $kickoff = Carbon::parse($match['utcDate'])->utc();

            $season = $kickoff->month >= 7
                ? $kickoff->year
                : $kickoff->year - 1;

            $homeTeam = Team::firstOrCreate(
                [
                    'external_id' => $match['homeTeam']['id'],
                ],
                [
                    'name' => $match['homeTeam']['name'],
                    'short_name' => $match['homeTeam']['shortName'],
                    'tla' => $match['homeTeam']['tla'] ?? null,
                    'crest' => $match['homeTeam']['crest'] ?? null,
                ]
            );

            $awayTeam = Team::firstOrCreate(
                [
                    'external_id' => $match['awayTeam']['id'],
                ],
                [
                    'name' => $match['awayTeam']['name'],
                    'short_name' => $match['awayTeam']['shortName'],
                    'tla' => $match['awayTeam']['tla'] ?? null,
                    'crest' => $match['awayTeam']['crest'] ?? null,
                ]
            );

            $fixture = Fixture::updateOrCreate(
                [
                    'external_id' => (string) $match['id'],
                ],
                [
                    'season' => $season,

                    'matchday' => $match['matchday'],

                    'home_team_id' => $homeTeam->id,

                    'away_team_id' => $awayTeam->id,

                    'kickoff_at' => $kickoff,

                    'status' => $match['status'],

                    'home_score' => $match['score']['fullTime']['home'],

                    'away_score' => $match['score']['fullTime']['away'],
                ],
            );

            /*
             * Recalculate prediction points whenever a score is available.
             *
             * This also handles live score changes because the importer
             * updates the fixture first and then recalculates the points.
             */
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