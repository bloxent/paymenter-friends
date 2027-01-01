<?php

namespace Paymenter\Extensions\Others\BloxentFriends\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The link of one person, and what it brings. */
class Link extends Model
{
    protected $table = 'ext_bloxent_friends_links';

    protected $guarded = [];

    protected $attributes = ['is_on' => true, 'is_partner' => false, 'visits' => 0];

    protected $casts = ['is_partner' => 'boolean', 'is_on' => 'boolean', 'percent' => 'float', 'bills' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function people(): HasMany
    {
        return $this->hasMany(Person::class);
    }
}
