<?php

namespace Paymenter\Extensions\Others\BloxentFriends;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Events\Invoice\Paid;
use App\Events\InvoiceTransaction\Updated as TransactionUpdated;
use App\Events\User\Created as UserCreated;
use App\Helpers\ExtensionHelper;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentFriends\Livewire\Invited;
use Paymenter\Extensions\Others\BloxentFriends\Livewire\Mine;
use Paymenter\Extensions\Others\BloxentFriends\Models\Earning;
use Paymenter\Extensions\Others\BloxentFriends\Models\Link;
use Paymenter\Extensions\Others\BloxentFriends\Models\Payout;
use Paymenter\Extensions\Others\BloxentFriends\Models\Person;
use Paymenter\Extensions\Others\BloxentFriends\Models\Step;

#[ExtensionMeta(
    name: 'Friends',
    description: 'Customers invite friends and both get something, with steps that rise. Partners with terms of their own can ask for money instead of credit.',
    version: '1.1.0',
    author: 'Bloxent by Zrzur',
    url: 'https://github.com/bloxent/paymenter-friends',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBmaWxsPSJub25lIj48bWFzayBpZD0iaCI+PHJlY3Qgd2lkdGg9IjEyOCIgaGVpZ2h0PSIxMjgiIGZpbGw9IiNmZmYiLz48cGF0aCBkPSJNODggMTE0Qzc0IDEwNCA2MiA5NCA2MiA4MEExMy41MDAgMTMuNTAwIDAgMCAxIDg4IDc0QTEzLjUwMCAxMy41MDAgMCAwIDEgMTE0IDgwQzExNCA5NCAxMDIgMTA0IDg4IDExNFoiIGZpbGw9IiMwMDAiIHN0cm9rZT0iIzAwMCIgc3Ryb2tlLXdpZHRoPSIxNiIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjwvbWFzaz48ZyBtYXNrPSJ1cmwoI2gpIj48Y2lyY2xlIGN4PSI1MCIgY3k9IjM4IiByPSIyNSIgZmlsbD0iIzhFODdFMCIvPjxwYXRoIGQ9Ik04IDExMmE3IDcgMCAwIDEtMS00YTQzIDM4IDAgMCAxIDg2IDBhNyA3IDAgMCAxLTcgN0gxNWE3IDcgMCAwIDEtNy0zWiIgZmlsbD0iIzhFODdFMCIvPjwvZz48cGF0aCBkPSJNODggMTE0Qzc0IDEwNCA2MiA5NCA2MiA4MEExMy41MDAgMTMuNTAwIDAgMCAxIDg4IDc0QTEzLjUwMCAxMy41MDAgMCAwIDEgMTE0IDgwQzExNCA5NCAxMDIgMTA0IDg4IDExNFoiIGZpbGw9IiNGMkFCNjIiLz48L3N2Zz4=',
)]
class BloxentFriends extends Extension
{
    private const string PATH = 'extensions/Others/BloxentFriends/database/migrations';

    public function getConfig($values = []): array
    {
        $number = fn (string $name, string $label, int $default, int $most, string $about = '', string $suffix = ''): array => ['name' => $name, 'type' => 'number', 'label' => $label, 'default' => $default, 'min_value' => 0, 'max_value' => $most, 'required' => false] + ($about ? ['description' => $about] : []) + ($suffix ? ['suffix' => $suffix] : []);

        return [
            $number('percent', 'What the one who invites gets', 10, 100, 'Of every bill the friend pays with real money, as credit.', '%'),
            $number('bills', 'For how many bills of a friend', 1, 1000, '0: for all of them, always.'),
            $number('friend', 'What the friend gets back of the first bill', 10, 100, 'As credit. 0: nothing.', '%'),
            $number('wait', 'Days until it is given', 14, 365, 'As long as you take money back. After a refund nothing is given.'),
            $number('keep', 'Days an accepted invitation holds', 30, 365, 'The cookie for it is set only when somebody presses the button.'),
            $number('least', 'Partners: least amount to pay out', 0, 100000, '0: partners get credit too. You send the money yourself and mark it here.'),
            ['name' => 'own', 'type' => 'checkbox', 'label' => 'Customers may choose the end of their link', 'default' => false, 'required' => false, 'description' => 'For example /invite/cedar. You can change it at any time.'],
        ];
    }

    public function boot(): void
    {
        View::addNamespace('bxfriends', __DIR__.'/resources/views');
        Lang::addNamespace('bxfriends', __DIR__.'/lang');
        Livewire::component('bxfriends.invited', Invited::class);
        Livewire::component('bxfriends.mine', Mine::class);
        foreach ([Link::class, Earning::class, Payout::class, Step::class] as $one) {
            Gate::policy($one, FriendsPolicy::class);
        }
        Event::listen('permissions', fn (): array => ['admin.bxfriends.view' => 'View invitations and what they brought', 'admin.bxfriends.update' => 'Change links and partners, decide about what waits', 'admin.bxfriends.pay' => 'Mark payouts to partners as paid or refused']);
        $number = fn (string $name, float $default): float => max(0, (float) (is_numeric($value = $this->config($name)) ? $value : $default));
        Friends::$set = ['percent' => min(100, $number('percent', 10)), 'bills' => (int) $number('bills', 1), 'friend' => min(100, $number('friend', 10)), 'wait' => (int) $number('wait', 14), 'keep' => max(1, (int) $number('keep', 30)), 'least' => $number('least', 0), 'own' => (bool) $this->config('own')];

        Route::middleware(['web', 'throttle:60,1,bxfriends-invited'])->get('/invite/{code}', Invited::class)->name('bxfriends.invited');
        Route::middleware(['web', 'auth'])->get('/account/friends', Mine::class)->name('bxfriends.mine');
        Event::listen('navigation.account', fn (): array => ['name' => __('bxfriends::t.menu'), 'url' => route('bxfriends.mine'), 'icon' => 'ri-user-add', 'params' => [], 'priority' => 45]);

        Event::listen(UserCreated::class, function (UserCreated $event): void {
            // Not when the team makes an account.
            if (Auth::check() || Filament::getCurrentPanel()?->getId() === 'admin' || ! is_string($code = request()->cookie(Friends::COOKIE))) {
                return;
            }
            Friends::came($event->user, $code);
            Cookie::queue(Cookie::forget(Friends::COOKIE));
        });
        Event::listen(Paid::class, fn (Paid $event) => Book::paid($event->invoice));
        Event::listen(TransactionUpdated::class, fn (TransactionUpdated $event) => Book::refunded($event->invoiceTransaction));
        if (app()->runningInConsole()) {
            Schedule::call(fn () => Book::due())->name('bxfriends-due')->hourly()->withoutOverlapping(60)->onOneServer();
        }

        Event::listen('bxguard.data', fn (User $user): array => ['friends' => [
            'link' => Link::where('user_id', $user->id)->first(['code', 'name', 'is_partner', 'visits', 'created_at'])?->toArray(), 'invited' => Person::where('user_id', $user->id)->exists(),
            'earned' => Earning::where('user_id', $user->id)->get(['side', 'amount', 'currency_code', 'state', 'created_at'])->toArray(), 'payouts' => Payout::where('user_id', $user->id)->get(['amount', 'currency_code', 'where', 'state', 'created_at'])->toArray(),
        ]]);
        Event::listen('bxguard.forget', fn (User $user) => Friends::forget($user));
    }

    public function installed(): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function upgraded($old = null): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function uninstalled(): void
    {
        ExtensionHelper::rollbackMigrations(self::PATH);
    }
}
