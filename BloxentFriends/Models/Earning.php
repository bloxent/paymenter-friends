<?php

namespace Paymenter\Extensions\Others\BloxentFriends\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Invoice;

/** What one paid bill brings to one side. */
class Earning extends Model
{
    protected $table = 'ext_bloxent_friends_earnings';

    protected $guarded = [];

    protected $casts = ['percent' => 'float', 'amount' => 'float', 'due_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }
}
