<?php

namespace Paymenter\Extensions\Others\BloxentFriends;

use Illuminate\Support\Collection;
use Paymenter\Extensions\Others\BloxentFriends\Models\Link;
use Paymenter\Extensions\Others\BloxentFriends\Models\Reached;
use Paymenter\Extensions\Others\BloxentFriends\Models\Step;

/** The more friends stay, the more there is: a higher part of their bills, and a gift on the way. */
class Steps
{
    /** Terms agreed with one person stay as agreed. */
    public static function has(Link $link): bool
    {
        return $link->percent === null;
    }

    /** Friends whose money stayed: the days of a refund are over, and it did not go back. */
    public static function friends(Link $link): int
    {
        return $link->people()->whereHas('earnings', fn ($query) => $query->whereIn('state', ['given', 'ready', 'asked', 'paid']))->count();
    }

    /** What this link brings now, the steps included. A step never lowers it. */
    public static function percent(Link $link): float
    {
        $base = Friends::$set['percent'];
        if (! self::has($link) || ! Step::whereNotNull('percent')->exists()) {
            return $link->percent ?? $base;
        }

        return max($base, (float) Step::where('friends', '<=', self::friends($link))->max('percent'));
    }

    /** Gives what was reached, once, and takes it back when the friends went with their money. */
    public static function look(Link $link): void
    {
        if (! $link->user_id || (! Step::exists() && ! Reached::where('link_id', $link->id)->exists())) {
            return;
        }
        Book::hold($link->user_id, function () use ($link): void {
            $friends = self::friends($link);
            $there = Reached::where('link_id', $link->id)->get()->keyBy('step_id');
            foreach ($there as $one) {
                if (! $one->is_back && $friends < $one->friends) {
                    $one->update(['is_back' => true]);
                    Book::credit($link->user_id, $one->currency_code, -$one->gift);
                }
            }
            if (! $link->is_on || ! self::has($link)) {
                return;
            }
            foreach (Step::where('friends', '<=', $friends)->orderBy('friends')->get() as $step) {
                $one = $there->get($step->id);
                if ($one && ! $one->is_back) {
                    continue;
                }
                $new = ['friends' => $step->friends, 'gift' => $step->gift ?? 0, 'currency_code' => config('settings.default_currency'), 'is_back' => false];
                $one ? $one->update($new) : Reached::create($new + ['link_id' => $link->id, 'step_id' => $step->id]);
                Book::credit($link->user_id, $new['currency_code'], (float) $new['gift']);
            }
        });
    }

    /** @return array{friends: int, steps: Collection<int, Step>, next: ?Step, part: int}|null for the page of the account */
    public static function show(Link $link): ?array
    {
        if (! $link->is_on || ! self::has($link) || ($steps = Step::orderBy('friends')->get())->isEmpty()) {
            return null;
        }
        $friends = self::friends($link);
        $next = $steps->first(fn (Step $one): bool => $one->friends > $friends);

        return ['friends' => $friends, 'steps' => $steps, 'next' => $next, 'part' => $next ? (int) floor($friends / $next->friends * 100) : 100];
    }
}
