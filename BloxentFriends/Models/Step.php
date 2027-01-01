<?php

namespace Paymenter\Extensions\Others\BloxentFriends\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** From so many friends on there is more. */
class Step extends Model
{
    protected $table = 'ext_bloxent_friends_steps';

    protected $guarded = ['id'];

    protected $casts = ['friends' => 'integer', 'percent' => 'float', 'gift' => 'float'];

    public function reached(): HasMany
    {
        return $this->hasMany(Reached::class);
    }
}
