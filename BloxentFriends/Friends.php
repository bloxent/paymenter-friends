<?php

namespace Paymenter\Extensions\Others\BloxentFriends;

use App\Models\User;
use App\Models\UserSession;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentFriends\Models\Link;
use Paymenter\Extensions\Others\BloxentFriends\Models\Person;

/** Who invited whom. */
class Friends
{
    public const string COOKIE = 'bxfriends';

    /** @var array{percent:float, bills:int, friend:float, wait:int, keep:int, least:float, own:bool} */
    public static array $set = ['percent' => 10.0, 'bills' => 1, 'friend' => 10.0, 'wait' => 14, 'keep' => 30, 'least' => 0.0, 'own' => false];

    /** The link of this person. Made the first time they look. */
    public static function link(User $user): Link
    {
        return Link::where('user_id', $user->id)->first() ?? Link::createOrFirst(['user_id' => $user->id], ['code' => self::code()]);
    }

    public static function code(): string
    {
        do {
            // Without letters and numbers that look alike.
            $code = collect(range(1, 8))->map(fn (): string => 'abcdefghjkmnpqrstuvwxyz23456789'[random_int(0, 30)])->join('');
        } while (Link::where('code', $code)->exists());

        return $code;
    }

    public static function find(?string $code): ?Link
    {
        $link = is_string($code) && preg_match('/^[a-z0-9-]{3,30}$/', $code = Str::lower($code)) ? Link::where(['code' => $code, 'is_on' => true])->whereNotNull('user_id')->with('user')->first() : null;

        return $link?->user ? $link : null;
    }

    public static function percent(Link $link): float
    {
        return Steps::percent($link);
    }

    /** 0: every bill. */
    public static function bills(Link $link): int
    {
        return $link->bills ?? self::$set['bills'];
    }

    /** An ending of one's own instead of eight letters. The old link ends with it. */
    public static function rename(User $user, string $code): void
    {
        $link = self::link($user);
        $code = Str::lower(trim($code));
        if ($code === $link->code) {
            return;
        }
        if (! self::$set['own'] || ! $link->is_on) {
            throw new Refused('code_off');
        }
        if (! preg_match('/^[a-z0-9](?:[a-z0-9-]{1,28})[a-z0-9]$/', $code)) {
            throw new Refused('code_bad');
        }
        if (RateLimiter::tooManyAttempts($key = "bxfriends.code.$user->id", 5)) {
            throw new Refused('code_often');
        }
        RateLimiter::hit($key, 86400);
        try {
            if (Link::where('code', $code)->exists()) {
                throw new Refused('code_taken');
            }
            $link->update(['code' => $code]);
        } catch (UniqueConstraintViolationException) {
            throw new Refused('code_taken');
        }
    }

    /** A new account, made by somebody who said yes to an invitation. */
    public static function came(User $user, ?string $code): ?Person
    {
        $link = self::find($code);
        if (! $link || $user->role_id || $link->user_id === $user->id) {
            return null;
        }

        return Person::createOrFirst(['user_id' => $user->id], ['link_id' => $link->id]);
    }

    /** Both were seen at the same address: one household, or one person twice. A human decides. */
    public static function alike(Person $person): bool
    {
        if ($person->is_cleared || ! $person->user_id || ! $person->link?->user_id) {
            return false;
        }
        $at = fn (int $user) => UserSession::where('user_id', $user)->whereNotNull('ip_address')->distinct();

        return $at($person->user_id)->whereIn('ip_address', $at($person->link->user_id)->select('ip_address'))->exists();
    }

    /** The account goes. What was booked stays, without a name. */
    public static function forget(User $user): void
    {
        Link::where('user_id', $user->id)->get()->each(fn (Link $link) => $link->update(['user_id' => null, 'name' => null, 'is_on' => false, 'code' => self::code()]));
        Person::where('user_id', $user->id)->update(['user_id' => null]);
        Models\Payout::where('user_id', $user->id)->update(['user_id' => null, 'where' => null]);
        Models\Earning::where('user_id', $user->id)->update(['user_id' => null]);
    }
}
