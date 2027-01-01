<?php

namespace Paymenter\Extensions\Others\BloxentFriends;

use App\Enums\InvoiceTransactionStatus;
use App\Models\Invoice;
use App\Models\InvoiceTransaction;
use App\Models\User;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Paymenter\Extensions\Others\BloxentFriends\Models\Earning;
use Paymenter\Extensions\Others\BloxentFriends\Models\Payout;
use Paymenter\Extensions\Others\BloxentFriends\Models\Person;

/**
 * What an invitation brings, from the paid bill until it is credit or money.
 *
 * waiting: the days of a refund are not over. look: a human decides. ready: a partner chooses.
 * asked: in a payout. given: is credit. paid: went out. back: refunded. refused: not given.
 */
class Book
{
    /** Two presses, or a refund and the clock, come one after the other. */
    public static function hold(?int $user, Closure $do): mixed
    {
        return DB::transaction(function () use ($user, $do) {
            User::whereKey($user)->lockForUpdate()->first();

            return $do();
        });
    }

    /** What came in as real money. Credit was paid for before, or was a gift. */
    private static function money(Invoice $invoice, bool $kept = false): float
    {
        return (float) $invoice->transactions->filter(fn (InvoiceTransaction $one): bool => ! $one->is_credit_transaction && $one->status === InvoiceTransactionStatus::Succeeded)
            ->sum(fn (InvoiceTransaction $one): float => (float) $one->amount - ($kept ? (float) $one->refunded_amount : 0));
    }

    public static function paid(Invoice $invoice): void
    {
        $person = Person::where('user_id', $invoice->user_id)->with('link')->first();
        $invoice = $person ? $invoice->fresh('transactions') : null;
        if (! $invoice || $invoice->status !== Invoice::STATUS_PAID || ($money = self::money($invoice)) <= 0) {
            return;
        }
        self::hold($invoice->user_id, function () use ($person, $invoice, $money): void {
            $link = $person->link;
            $before = fn (string $side): int => $person->earnings()->where('side', $side)->where('state', '!=', 'back')->where('invoice_id', '!=', $invoice->id)->count();
            $most = Friends::bills($link);
            if ($link->is_on && $link->user_id && (! $most || $before('inviter') < $most)) {
                self::write($person, $link->user_id, $invoice, 'inviter', Friends::percent($link), $money);
            }
            if ($before('friend') < 1) {
                self::write($person, $person->user_id, $invoice, 'friend', Friends::$set['friend'], $money);
            }
        });
    }

    private static function write(Person $person, int $user, Invoice $invoice, string $side, float $percent, float $money): void
    {
        $amount = round($money * $percent / 100, 2);
        if ($amount > 0) {
            Earning::createOrFirst(['invoice_id' => $invoice->id, 'side' => $side], ['person_id' => $person->id, 'user_id' => $user, 'currency_code' => $invoice->currency_code, 'percent' => $percent, 'amount' => $amount, 'due_at' => now()->addDays(Friends::$set['wait'])]);
        }
    }

    /** The days are over. Runs every hour. */
    public static function due(): int
    {
        $done = 0;
        Earning::where('state', 'waiting')->where('due_at', '<=', now())->whereNotNull('user_id')->with('person.link')->chunkById(200, function (Collection $some) use (&$done): void {
            foreach ($some as $one) {
                Friends::alike($one->person) ? Earning::whereKey($one->id)->where('state', 'waiting')->update(['state' => 'look']) : self::release($one, 'waiting');
                $done++;
            }
        });

        return $done;
    }

    /** To a partner as money they can choose about, to everybody else as credit. */
    public static function release(Earning $one, string $from): bool
    {
        $done = self::hold($one->user_id, function () use ($one, $from): bool {
            $one = Earning::with('person.link')->find($one->id);
            if (! $one || $one->state !== $from || ! $one->user_id) {
                return false;
            }
            if ($one->side === 'inviter' && Friends::$set['least'] > 0 && $one->person->link->is_partner) {
                return $one->update(['state' => 'ready']);
            }
            $one->update(['state' => 'given']);
            self::credit($one->user_id, $one->currency_code, $one->amount);

            return true;
        });
        if ($done && ($link = Person::with('link')->find($one->person_id)?->link)) {
            Steps::look($link);
        }

        return $done;
    }

    /** The team looked: these are two people. Holds for all bills of this friend. */
    public static function clear(Earning $one): void
    {
        $one->person->update(['is_cleared' => true]);
        Earning::where('person_id', $one->person_id)->where('state', 'look')->get()->each(fn (Earning $each) => self::release($each, 'look'));
    }

    /** Never below zero: what was spent is gone. */
    public static function credit(int $user, string $currency, float $amount): void
    {
        $user = User::findOrFail($user);
        $credit = $user->credits()->where('currency_code', $currency)->lockForUpdate()->first();
        if ($credit) {
            $credit->amount = max(0, round((float) $credit->amount + $amount, 2));
            $credit->save();
        } elseif ($amount > 0) {
            $user->credits()->create(['currency_code' => $currency, 'amount' => $amount]);
        }
    }

    /** With the money goes what it brought, for as long as we still hold it. */
    public static function refunded(InvoiceTransaction $payment): void
    {
        if ($payment->is_credit_transaction || (float) $payment->refunded_amount <= 0 || ! Earning::where('invoice_id', $payment->invoice_id)->exists()) {
            return;
        }
        $kept = max(0, self::money($payment->invoice()->with('transactions')->first(), true));
        foreach (Earning::where('invoice_id', $payment->invoice_id)->pluck('user_id', 'id') as $id => $user) {
            self::hold($user, function () use ($id, $kept): void {
                $one = Earning::with('payout')->find($id);
                $now = round($kept * $one->percent / 100, 2);
                $less = round($one->amount - $now, 2);
                if ($less <= 0 || in_array($one->state, ['paid', 'refused', 'back'], true)) {
                    return;
                }
                if ($one->state === 'given' && $one->user_id) {
                    self::credit($one->user_id, $one->currency_code, -$less);
                }
                if ($one->state === 'asked' && $one->payout) {
                    $left = round($one->payout->amount - $less, 2);
                    $one->payout->update(['amount' => max(0, $left)] + ($left <= 0 ? ['state' => 'refused', 'done_at' => now(), 'where' => null] : []));
                }
                $one->update(['amount' => $now] + ($now <= 0 ? ['state' => 'back'] : []));
            });
        }
        if ($link = Earning::where('invoice_id', $payment->invoice_id)->with('person.link')->first()?->person?->link) {
            Steps::look($link);
        }
    }

    /** @return Collection<string, float> currency => what a partner can choose about */
    public static function ready(User $user): Collection
    {
        return Earning::where(['user_id' => $user->id, 'state' => 'ready'])->selectRaw('currency_code, sum(amount) as amount')->groupBy('currency_code')->pluck('amount', 'currency_code')->map(fn ($one): float => round((float) $one, 2));
    }

    public static function toCredit(User $user, string $currency): float
    {
        return self::hold($user->id, function () use ($user, $currency): float {
            $amount = self::ready($user)[$currency] ?? 0.0;
            if ($amount <= 0) {
                throw new Refused('nothing');
            }
            Earning::where(['user_id' => $user->id, 'state' => 'ready', 'currency_code' => $currency])->update(['state' => 'given']);
            self::credit($user->id, $currency, $amount);

            return $amount;
        });
    }

    public static function ask(User $user, string $currency, string $where): Payout
    {
        return self::hold($user->id, function () use ($user, $currency, $where): Payout {
            if (! Friends::$set['least'] || ! Friends::link($user)->is_partner) {
                throw new Refused('no_partner');
            }
            $amount = self::ready($user)[$currency] ?? 0.0;
            if ($amount <= 0) {
                throw new Refused('nothing');
            }
            if ($amount < Friends::$set['least']) {
                throw new Refused('too_little');
            }
            $payout = Payout::create(['user_id' => $user->id, 'currency_code' => $currency, 'amount' => $amount, 'where' => trim($where)]);
            Earning::where(['user_id' => $user->id, 'state' => 'ready', 'currency_code' => $currency])->update(['state' => 'asked', 'payout_id' => $payout->id]);

            return $payout;
        });
    }

    /** The team sent the money itself, or did not. Then the partner can choose again. */
    public static function settle(Payout $payout, bool $paid, ?string $note = null): bool
    {
        return self::hold($payout->user_id, function () use ($payout, $paid, $note): bool {
            // Where the money goes is needed no longer.
            $new = ['state' => $paid ? 'paid' : 'refused', 'note' => $note, 'done_at' => now(), 'where' => null];
            if (! Payout::whereKey($payout->id)->where('state', 'asked')->update($new)) {
                return false;
            }
            Earning::where(['payout_id' => $payout->id, 'state' => 'asked'])->update($paid ? ['state' => 'paid'] : ['state' => 'ready', 'payout_id' => null]);

            return true;
        });
    }
}
