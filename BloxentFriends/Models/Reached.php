<?php

namespace Paymenter\Extensions\Others\BloxentFriends\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reached extends Model
{
    protected $table = 'ext_bloxent_friends_reached';

    protected $guarded = ['id'];

    protected $casts = ['friends' => 'integer', 'gift' => 'float', 'is_back' => 'boolean'];

    public function step(): BelongsTo
    {
        return $this->belongsTo(Step::class);
    }

    public function link(): BelongsTo
    {
        return $this->belongsTo(Link::class);
    }
}
