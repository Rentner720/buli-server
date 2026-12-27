<?php

namespace App\Services;

use App\Models\TablePrediction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Connects a pending registration with an imported account without email. */
class AccountLinkService
{
    public const PLACEHOLDER_DOMAIN = '@import.invalid';

    /**
     * The imported account keeps its id and name (and so all tips and payouts)
     * and takes over the login data. The registration is removed.
     */
    public function link(int $pendingId, int $placeholderId): User
    {
        return DB::transaction(function () use ($pendingId, $placeholderId) {
            $pending = User::where('approved', false)->findOrFail($pendingId);
            $account = User::where('email', 'like', '%'.self::PLACEHOLDER_DOMAIN)->findOrFail($placeholderId);

            if ($pending->predictions()->exists()
                || TablePrediction::where('user_id', $pending->id)->exists()
                || $pending->settlements()->exists()) {
                throw new InvalidArgumentException("{$pending->name} hat bereits eigene Tipps und kann nicht verknüpft werden.");
            }

            $login = [
                'email' => $pending->email,
                'password' => $pending->getRawOriginal('password'),
                'email_verified_at' => $pending->email_verified_at,
                'approved' => true,
            ];

            // Delete first: the email address is unique.
            $pending->delete();
            $account->forceFill($login)->save();

            return $account;
        });
    }
}
