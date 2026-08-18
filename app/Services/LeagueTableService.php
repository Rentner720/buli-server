<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Team;
use Illuminate\Support\Collection;

class LeagueTableService
{
    public function currentSeason(int $season): Collection
    {
        $fixtures = Fixture::query()
            ->where('season', $season)
            ->where('status', 'FINISHED')
            ->whereNotNull('home_score')
            ->whereNotNull('away_score')
            ->get();
            
        $teamIds = Fixture::query()
            ->where('season', $season)
            ->get(['home_team_id', 'away_team_id'])
            ->flatMap(fn ($fixture) => [
                $fixture->home_team_id,
                $fixture->away_team_id,
            ])
            ->unique()
            ->values();

        $teams = Team::query()
            ->whereIn('id', $teamIds)
            ->orderBy('name')
            ->get();

        $table = $teams->map(function (Team $team) {
            return [
                'team' => $team,
                'played' => 0,
                'won' => 0,
                'drawn' => 0,
                'lost' => 0,
                'goals_for' => 0,
                'goals_against' => 0,
                'goal_difference' => 0,
                'points' => 0,
            ];
        });

        foreach ($fixtures as $fixture) {
            $homeIndex = $table->search(
                fn ($row) => $row['team']->id === $fixture->home_team_id
            );

            $awayIndex = $table->search(
                fn ($row) => $row['team']->id === $fixture->away_team_id
            );

            if ($homeIndex === false || $awayIndex === false) {
                continue;
            }

            $homeGoals = (int) $fixture->home_score;
            $awayGoals = (int) $fixture->away_score;

            $home = $table[$homeIndex];
            $away = $table[$awayIndex];

            $home['played']++;
            $away['played']++;

            $home['goals_for'] += $homeGoals;
            $home['goals_against'] += $awayGoals;

            $away['goals_for'] += $awayGoals;
            $away['goals_against'] += $homeGoals;

            if ($homeGoals > $awayGoals) {
                $home['won']++;
                $home['points'] += 3;
                $away['lost']++;
            } elseif ($homeGoals < $awayGoals) {
                $away['won']++;
                $away['points'] += 3;
                $home['lost']++;
            } else {
                $home['drawn']++;
                $away['drawn']++;
                $home['points']++;
                $away['points']++;
            }

            $home['goal_difference'] =
                $home['goals_for'] - $home['goals_against'];

            $away['goal_difference'] =
                $away['goals_for'] - $away['goals_against'];

            $table->put($homeIndex, $home);
            $table->put($awayIndex, $away);
        }

        return $table
            ->sort(function ($a, $b) {
                return [
                    $b['points'],
                    $b['goal_difference'],
                    $b['goals_for'],
                ] <=> [
                    $a['points'],
                    $a['goal_difference'],
                    $a['goals_for'],
                ];
            })
            ->values()
            ->map(function ($row, $index) {
                $row['position'] = $index + 1;

                return $row;
            });
    }

    public function positionForTeam(int $season, int $teamId): ?int
    {
        $standings = $this->currentSeason($season);

        $team = $standings->first(
            fn ($row) => $row['team']->id === $teamId
        );

        return $team['position'] ?? null;
    }

    public function lastFiveResultsForTeams(int $season, Collection $teamIds): Collection
    {
        if ($teamIds->isEmpty()) {
            return collect();
        }

        $fixtures = Fixture::query()
            ->where('season', $season)
            ->where('status', 'FINISHED')
            ->whereNotNull('home_score')
            ->whereNotNull('away_score')
            ->where(function ($query) use ($teamIds) {
                $query->whereIn('home_team_id', $teamIds)
                    ->orWhereIn('away_team_id', $teamIds);
            })
            ->orderByDesc('kickoff_at')
            ->get();

        $results = collect();

        foreach ($teamIds as $teamId) {
            $results->put($teamId, collect());
        }

        foreach ($fixtures as $fixture) {
            foreach ([$fixture->home_team_id, $fixture->away_team_id] as $teamId) {
                if (!$teamIds->contains($teamId)) {
                    continue;
                }

                if ($results[$teamId]->count() >= 5) {
                    continue;
                }

                if ($fixture->home_team_id === $teamId) {
                    $result = match (true) {
                        $fixture->home_score > $fixture->away_score => 'W',
                        $fixture->home_score < $fixture->away_score => 'L',
                        default => 'D',
                    };
                } else {
                    $result = match (true) {
                        $fixture->away_score > $fixture->home_score => 'W',
                        $fixture->away_score < $fixture->home_score => 'L',
                        default => 'D',
                    };
                }

                $results[$teamId]->prepend($result);
            }
        }

        return $results;
    }
}