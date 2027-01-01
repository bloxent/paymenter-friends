<?php

namespace Paymenter\Extensions\Others\BloxentFriends;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Paymenter\Extensions\Others\BloxentFriends\Models\Link;
use Paymenter\Extensions\Others\BloxentFriends\Models\Payout;
use Paymenter\Extensions\Others\BloxentFriends\Models\Step;

class FriendsPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('admin.bxfriends.view');
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('admin.bxfriends.update');
    }

    /** Money that leaves the house is a right of its own. */
    public function update(User $user, ?Model $one = null): bool
    {
        return $user->hasPermission($one instanceof Payout ? 'admin.bxfriends.pay' : 'admin.bxfriends.update');
    }

    /** A link is turned off. With it would go what it earned. */
    public function delete(User $user, Model $one): bool
    {
        return ($one instanceof Step || ($one instanceof Link && ! $one->people()->exists())) && $this->create($user);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
