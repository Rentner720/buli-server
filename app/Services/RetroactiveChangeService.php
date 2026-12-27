<?php

namespace App\Services;

use App\Models\ChangeLog;
use App\Models\Fixture;
use App\Models\Prediction;
use App\Models\TablePrediction;
use App\Models\Team;
use App\Models\User;
use App\Models\UserSeason;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RetroactiveChangeService
{
    public function __construct(
        private PredictionScoringService $scoring,
        private SettlementRecalculationService $settlements,
    ) {
    }

    /** Passing null for both scores removes the prediction. */
    public function prediction(User $admin, User $user, Fixture $fixture, ?int $home, ?int $away): void
    {
        if ($fixture->kickoff_at->isFuture()) {
            throw new InvalidArgumentException('Only closed matches can be changed.');
        }

        DB::transaction(function () use ($admin, $user, $fixture, $home, $away) {
            $prediction = Prediction::where('user_id', $user->id)
                ->where('fixture_id', $fixture->id)
                ->first();

            $old = $prediction ? "{$prediction->home_score}:{$prediction->away_score}" : null;
            $new = $home !== null ? "{$home}:{$away}" : null;

            if ($old === $new) {
                return;
            }

            $season = (int) $fixture->season;
            $amounts = $this->settlements->amounts($season);
            $oldPoints = $prediction?->points;
            $points = null;

            if ($new === null) {
                $prediction->delete();
            } else {
                $hasResult = $fixture->home_score !== null && $fixture->away_score !== null;
                $points = $hasResult
                    ? $this->scoring->calculate($home, $away, $fixture->home_score, $fixture->away_score)
                    : 0;

                Prediction::updateOrCreate(
                    ['user_id' => $user->id, 'fixture_id' => $fixture->id],
                    ['home_score' => $home, 'away_score' => $away, 'points' => $points],
                );
                UserSeason::firstOrCreate(['user_id' => $user->id, 'season' => $season]);
            }

            $this->settlements->matchday($season, (int) $fixture->matchday);

            $match = "{$fixture->homeTeam->short_name} – {$fixture->awayTeam->short_name}";

            $this->log($admin, $season, "Tipp von {$user->name}: {$match}", [
                'changes' => [[
                    'item' => "Spieltag {$fixture->matchday}, {$match} ({$user->name})",
                    'before' => $old,
                    'after' => $new,
                    'points_before' => $oldPoints,
                    'points_after' => $points,
                ]],
                'payouts' => $this->settlements->diff($amounts, $this->settlements->amounts($season)),
            ]);
        });
    }

    /** @param array<int, int> $teamIds Team ids from first to last place. */
    public function tablePrediction(User $admin, User $user, int $season, array $teamIds): void
    {
        DB::transaction(function () use ($admin, $user, $season, $teamIds) {
            $prediction = TablePrediction::firstOrCreate(['user_id' => $user->id, 'season' => $season]);
            $old = $prediction->positions()->orderBy('position')->pluck('team_id')->all();

            if ($old === $teamIds) {
                return;
            }

            $amounts = $this->settlements->amounts($season);
            $prediction->positions()->delete();

            foreach ($teamIds as $index => $teamId) {
                $prediction->positions()->create(['team_id' => $teamId, 'position' => $index + 1]);
            }

            UserSeason::firstOrCreate(['user_id' => $user->id, 'season' => $season]);
            $this->settlements->special($season);

            $names = Team::pluck('short_name', 'id');
            $list = fn (array $ids) => $ids
                ? collect($ids)->map(fn ($id, $i) => ($i + 1).'. '.$names[$id])->implode(', ')
                : null;

            $this->log($admin, $season, "Sondertipp von {$user->name}", [
                'changes' => [['item' => "Sondertipp ({$user->name})", 'before' => $list($old), 'after' => $list($teamIds)]],
                'payouts' => $this->settlements->diff($amounts, $this->settlements->amounts($season)),
            ]);
        });
    }

    public function log(User $admin, int $season, string $summary, array $details): void
    {
        ChangeLog::create([
            'admin_id' => $admin->id,
            'admin_name' => $admin->name,
            'season' => $season,
            'summary' => $summary,
            'details' => $details,
        ]);
    }
}
