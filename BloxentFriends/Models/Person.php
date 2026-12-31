<?php

namespace Paymenter\Extensions\Others\BloxentFriends\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Somebody who came through a link. */
class Person extends Model
{
    protected $table = 'ext_bloxent_friends_people';

    protected $guarded = [];

    protected $casts = ['is_cleared' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function link(): BelongsTo
    {
        return $this->belongsTo(Link::class);
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(Earning::class);
    }
}
