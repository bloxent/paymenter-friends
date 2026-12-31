<?php

namespace Paymenter\Extensions\Others\BloxentFriends\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A partner asked for money instead of credit. */
class Payout extends Model
{
    protected $table = 'ext_bloxent_friends_payouts';

    protected $guarded = [];

    protected $casts = ['amount' => 'float', 'where' => 'encrypted', 'done_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
