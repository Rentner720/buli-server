<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** proxy_id may enter tips for user_id once approved. */
class ProxyPermission extends Model
{
    protected $fillable = ['proxy_id', 'user_id', 'status', 'decided_by', 'decided_at'];

    public function proxy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proxy_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
