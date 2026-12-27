<?php

namespace App\Services;

use App\Models\UserSettlement;

class SettlementRecalculationService
{
    public function __construct(
        private MatchdayPayoutService $matchdays,
        private SpecialPredictionPayoutService $special,
    ) {
    }

    public function isMatchdaySettled(int $season, int $matchday): bool
    {
        return UserSettlement::where('season', $season)->get()
            ->contains(fn ($s) => isset($s->matchdays[(string) $matchday]));
    }

    public function isSpecialSettled(int $season): bool
    {
        return UserSettlement::where('season', $season)
            ->whereNotNull('special_prediction')
            ->exists();
    }

    /** Overwrites a settled matchday, otherwise settles it if it is complete. */
    public function matchday(int $season, int $matchday): void
    {
        $this->matchdays->calculateIfComplete(
            $matchday,
            $season,
            $this->isMatchdaySettled($season, $matchday),
        );
    }

    /** Only touches a Sondertipp that has already been settled. */
    public function special(int $season): void
    {
        if ($this->isSpecialSettled($season)) {
            $this->special->recalculate($season);
        }
    }

    /** @return array<string, array{user: string, item: string, amount: int}> */
    public function amounts(int $season): array
    {
        $amounts = [];

        foreach (UserSettlement::where('season', $season)->with('user')->get() as $s) {
            $entries = [];

            foreach ($s->matchdays ?? [] as $matchday => $entry) {
                $entries["Spieltag {$matchday}"] = $entry['amount'] ?? 0;
            }

            if ($s->special_prediction !== null) {
                $entries['Sondertipp'] = $s->special_prediction['amount'] ?? 0;
            }

            foreach ($entries as $item => $amount) {
                $amounts["{$s->user_id}|{$item}"] = [
                    'user' => $s->user->name,
                    'item' => $item,
                    'amount' => (int) $amount,
                ];
            }
        }

        return $amounts;
    }

    /** Every payout that differs between two amounts() snapshots. */
    public function diff(array $before, array $after): array
    {
        $changes = [];

        foreach ($before + $after as $key => $entry) {
            $old = $before[$key]['amount'] ?? 0;
            $new = $after[$key]['amount'] ?? 0;

            if ($old !== $new) {
                $changes[] = [
                    'user' => $entry['user'],
                    'item' => $entry['item'],
                    'before' => $old,
                    'after' => $new,
                ];
            }
        }

        return $changes;
    }
}
