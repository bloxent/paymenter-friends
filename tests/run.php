<?php
// tests/run.php: runs in a Paymenter with this extension in place, everything is rolled back at the end. Started by tests/run.sh.
chdir('/app');
require '/app/vendor/autoload.php';
require '/tmp/bx-assert.php';
$app = require '/app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Classes\Price;
use App\Enums\InvoiceTransactionStatus;
use App\Livewire\Auth\Register;
use App\Models\{Currency, Invoice, InvoiceTransaction, Role, User, UserSession};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{Auth, Cache, Cookie, DB, Event, Mail, Schema};
use Illuminate\Support\Str;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentFriends\{Book, Friends, Refused, Steps};
use Paymenter\Extensions\Others\BloxentFriends\Admin\Resources\{EarningResource, LinkResource, PayoutResource, StepResource};
use Paymenter\Extensions\Others\BloxentFriends\Livewire\{Invited, Mine};
use Paymenter\Extensions\Others\BloxentFriends\Models\{Earning, Link, Payout, Person, Step};

$good = $bad = 0;
function is(string $what, mixed $want, mixed $got): void
{
    global $good, $bad;
    if ($want === $got) { $good++; return; }
    $bad++; echo "WRONG  $what: wanted ".json_encode($want, 256).', got '.Str::limit(json_encode($got, 256), 300)."\n";
}
function has(string $what, string $needle, string $in, bool $yes = true): void { is($what, $yes, str_contains($in, $needle)); }
function no(string $what, string $why, Closure $do): void { try { $do(); is($what, $why, 'nothing stopped it'); } catch (Refused|DisplayException $e) { is($what, $why, $e->getMessage()); } catch (ValidationException $e) { is($what, $why, 'validation'); } }

if (! Schema::hasTable('ext_bloxent_friends_links')) { echo "Turn the extension on first.\n"; exit(1); }
$app->instance('db.transactions', $tm = new Illuminate\Foundation\Testing\DatabaseTransactionsManager([DB::getDefaultConnection()])); DB::connection()->setTransactionManager($tm);
DB::beginTransaction();
$end = fn () => (function () { [$all, $this->terminatingCallbacks] = [$this->terminatingCallbacks, []]; foreach ($all as $one) $this->call($one); })->call(app());
Event::listen(Illuminate\Foundation\Events\Terminating::class, $end);
try {
    Mail::fake(); Cache::setDefaultDriver('array'); config(['cache.limiter' => 'array']); $code = Currency::first()->code; Earning::query()->delete(); Step::query()->delete();
    $app->instance(Illuminate\Foundation\Vite::class, new class { public function __invoke() { return new Illuminate\Support\HtmlString(''); } public function __call($name, $with) { return ''; } });
    $set = fn (array $s = []) => Friends::$set = $s + ['percent' => 10.0, 'bills' => 1, 'friend' => 5.0, 'wait' => 14, 'keep' => 30, 'least' => 0.0, 'own' => false]; $set();
    $person = fn (?int $role = null) => tap(User::withoutEvents(fn () => User::create(['first_name' => 'Anna', 'last_name' => 'Secretname', 'email' => strtolower(Str::random(12)).'@example.com', 'password' => 'x'])), fn ($u) => $u->forceFill(['role_id' => $role, 'email_verified_at' => now()])->saveQuietly())->fresh();
    $bill = function (User $u, float $money, float $credit = 0, string $status = 'paid') use ($code) { $i = Invoice::withoutEvents(fn () => Invoice::create(['user_id' => $u->id, 'currency_code' => $code, 'status' => $status, 'due_at' => now()])); InvoiceTransaction::withoutEvents(function () use ($i, $money, $credit) { if ($money) $i->transactions()->create(['amount' => $money, 'status' => InvoiceTransactionStatus::Succeeded, 'transaction_id' => Str::random()]); if ($credit) $i->transactions()->create(['amount' => $credit, 'status' => InvoiceTransactionStatus::Succeeded, 'is_credit_transaction' => true]); }); return $i; };
    $pay = fn (User $u, float $money, float $credit = 0) => tap($bill($u, $money, $credit), fn ($i) => event(new App\Events\Invoice\Paid($i)));
    $refund = function (Invoice $i, float $sum) { $t = $i->transactions()->where('is_credit_transaction', false)->first(); InvoiceTransaction::withoutEvents(fn () => $t->update(['refunded_amount' => $sum])); event(new App\Events\InvoiceTransaction\Updated($t->fresh())); };
    $has = fn (User $u): float => (float) ($u->credits()->where('currency_code', $code)->value('amount') ?? 0); $of = fn (Invoice $i, string $side = 'inviter') => Earning::where(['invoice_id' => $i->id, 'side' => $side])->first(); $later = function (int $days = 15) { Carbon::setTestNow(now()->addDays($days)); Book::due(); };
    $friend = fn (User $a) => tap($person(), fn ($u) => Friends::came($u, Friends::link($a)->code));

    // Links.
    $a = $person(); $l = Friends::link($a); is('one link', $l->id, Friends::link($a)->id); is('its end', 1, preg_match('/^[a-z2-9]{8}$/', $l->code)); is('found', $l->id, Friends::find(Str::upper($l->code))?->id); foreach ([null, '', '../x', "x' or 1", str_repeat('a', 31), 'nobody99'] as $bad2) is('not found: '.json_encode($bad2), null, Friends::find($bad2)); $l->update(['is_on' => false]); is('turned off', null, Friends::find($l->code)); $l->update(['is_on' => true]);
    is('not oneself', null, Friends::came($a, $l->code)); $b = $person(); is('came', $l->id, Friends::came($b, $l->code)?->link_id); $a2 = $person(); is('the first one counts', $l->id, Friends::came($b, Friends::link($a2)->code)->link_id); $chief = $person(Role::create(['name' => 't'.Str::random(5), 'permissions' => ['admin.bxfriends.view', 'admin.bxfriends.update', 'admin.bxfriends.pay']])->id); is('not the team', null, Friends::came($chief, $l->code));

    // Bills.
    $i = $pay($b, 20); is('for both', [2.0, 1.0, 'waiting'], [$of($i)->amount, $of($i, 'friend')->amount, $of($i)->state]); is('for the right ones', [$a->id, $b->id], [$of($i)->user_id, $of($i, 'friend')->user_id]); Book::paid($i); is('once', 2, Earning::where('invoice_id', $i->id)->count()); $i2 = $pay($b, 20); is('only the first bill', 0, Earning::where('invoice_id', $i2->id)->count()); is('nobody invited', 0, Earning::where('invoice_id', $pay($person(), 50)->id)->count());
    is('not before its day', 0, Book::due()); is('nothing yet', 0.0, $has($a)); $later(); is('given', [2.0, 1.0, 'given'], [$has($a), $has($b), $of($i)->state]); Book::due(); is('given once', 2.0, $has($a));
    $c = $friend($a); is('credit is no money', 0, Earning::where('invoice_id', $pay($c, 0, 30)->id)->count()); $i = $pay($c, 10, 30); is('only the real part', 1.0, $of($i)->amount); $d = $friend($a); $open = $bill($d, 10, 0, 'pending'); Book::paid($open); is('an open bill', null, $of($open));
    $set(['bills' => 0]); $e = $friend($a); foreach ([1, 2, 3] as $n) $i = $pay($e, 10); is('all bills', 3, Earning::where(['side' => 'inviter'])->whereIn('person_id', Person::where('user_id', $e->id)->select('id'))->count()); is('the friend only once', 1, Earning::where(['side' => 'friend', 'user_id' => $e->id])->count()); $set(['bills' => 2]); $e = $friend($a); foreach ([1, 2, 3] as $n) $i = $pay($e, 10); is('two bills', null, $of($i)); $set(); $l->update(['percent' => 30, 'bills' => 0]); $e = $friend($a); $pay($e, 10); is('terms of their own', 3.0, $of($pay($e, 10))->amount); $l->update(['percent' => null, 'bills' => null]);
    $set(['friend' => 0.0]); is('nothing for the friend', null, $of($pay($friend($a), 10), 'friend')); $set(['percent' => 0.0]); is('nothing for the one who invites', null, $of($pay($friend($a), 10))); $set();

    // Refunds.
    $a = $person(); $f = $friend($a); $i = $pay($f, 100); $refund($i, 50); is('half back', [5.0, 'waiting'], [$of($i)->amount, $of($i)->state]); $refund($i, 50); is('said twice, counted once', 5.0, $of($i)->amount); $refund($i, 100); is('all back', 'back', $of($i)->state); $later(); is('nothing given', 0.0, $has($a)); $i = $pay($f, 100); is('the next bill counts instead', 10.0, $of($i)?->amount); $later(); is('given', 10.0, $has($a)); $refund($i, 100); is('taken back', [0.0, 'back'], [$has($a), $of($i)->state]);
    $f = $friend($a); $i = $pay($f, 100); $later(); $a->credits()->first()->update(['amount' => 3]); $refund($i, 100); is('never below zero', 0.0, $has($a));

    // One person twice?
    $at = fn (User $u, string $ip) => UserSession::create(['user_id' => $u->id, 'ip_address' => $ip, 'user_agent' => 'x', 'last_activity' => now()]); $f = $friend($a); $at($a, '192.0.2.7'); $at($f, '192.0.2.8'); is('two places', false, Friends::alike(Person::where('user_id', $f->id)->first())); $at($f, '192.0.2.7'); $i = $pay($f, 100); $later(); is('a human looks', ['look', 'look', 0.0], [$of($i)->state, $of($i, 'friend')->state, $has($a)]); Book::clear($of($i)); is('both get it', ['given', 'given', 10.0, 5.0], [$of($i)->state, $of($i, 'friend')->state, $has($a), $has($f)]); $set(['bills' => 0]); $i = $pay($f, 10); $later(); is('asked once', 'given', $of($i)->state); $set();

    // Partners.
    $set(['least' => 25.0]); $p = $person(); Friends::link($p)->update(['is_partner' => true, 'percent' => 20, 'bills' => 0]); $f = $friend($p); $i = $pay($f, 100); $later(); is('the partner chooses', ['ready', 0.0, 20.0], [$of($i)->state, $has($p), Book::ready($p)[$code]]); no('too little', 'too_little', fn () => Book::ask($p, $code, 'somewhere')); no('no partner', 'no_partner', fn () => Book::ask($a, $code, 'somewhere')); no('another currency', 'nothing', fn () => Book::ask($p, 'XXX', 'somewhere')); $i2 = $pay($f, 100); $later(); $o = Book::ask($p, $code, 'pay@example.com'); is('asked', [40.0, 'asked', 0], [$o->amount, $of($i)->state, Book::ready($p)->count()]); has('kept unreadable', 'pay@example.com', (string) DB::table('ext_bloxent_friends_payouts')->where('id', $o->id)->value('where'), false); no('not twice', 'nothing', fn () => Book::ask($p, $code, 'x'));
    $refund($i, 50); is('less in the payout', [30.0, 10.0], [$o->fresh()->amount, $of($i)->amount]); is('not paid', true, Book::settle($o, false, 'Which bank?')); is('can choose again', [30.0, 'refused', null], [Book::ready($p)[$code], $o->fresh()->state, $o->fresh()->where]); $o = Book::ask($p, $code, 'bank'); is('paid', true, Book::settle($o, true)); is('once', false, Book::settle($o, false)); is('all paid', ['paid', 'paid', null], [$of($i)->state, $o->fresh()->state, $o->fresh()->where]); $refund($i2, 100); is('what went out is out', 'paid', $of($i2)->state); $i = $pay($f, 50); $later(); is('or as credit', 10.0, Book::toCredit($p, $code)); is('there', [10.0, 'given'], [$has($p), $of($i)->state]); no('nothing left', 'nothing', fn () => Book::toCredit($p, $code)); $i = $pay($f, 200); $later(); $o = Book::ask($p, $code, 'bank'); $refund($i, 200); is('all of a payout back', ['refused', 0.0, 'back'], [$o->fresh()->state, $o->fresh()->amount, $of($i)->state]); $set();

    // The way of a friend.
    Auth::logout(); $l = Friends::link($a); $l->update(['name' => '<b>Ann</b>', 'visits' => 0]); $w = Livewire::test(Invited::class, ['code' => $l->code]); has('name', '&lt;b&gt;Ann', $w->html()); has('what one gets', '5%', $w->html()); has('no whole name', 'Secretname', $w->html(), false); Livewire::test(Invited::class, ['code' => $l->code]); is('one visit', 1, $l->fresh()->visits); is('no cookie before a yes', false, Cookie::hasQueued(Friends::COOKIE)); $w->call('yes')->assertRedirect(route('register')); is('then one', $l->code, Cookie::queued(Friends::COOKIE)?->getValue()); Cookie::unqueue(Friends::COOKIE);
    $new = function (?string $cookie) use ($app) { $app['request']->cookies->remove(Friends::COOKIE); if ($cookie) $app['request']->cookies->set(Friends::COOKIE, $cookie); $u = User::create(['first_name' => 'N', 'last_name' => 'N', 'email' => strtolower(Str::random(12)).'@example.com', 'password' => 'x']); return Person::where('user_id', $u->id)->first()?->link_id; }; is('a new account', $l->id, $new($l->code)); is('without', null, $new(null)); is('nonsense', null, $new('zz../')); Auth::login($chief); is('made by the team', null, $new($l->code)); Auth::logout();
    Auth::login($a); has('has an account', __('bxfriends::t.only_new'), Livewire::test(Invited::class, ['code' => $l->code])->html()); is('own visit does not count', 1, $l->fresh()->visits); try { Livewire::test(Invited::class, ['code' => 'nobody99']); $got = 'open'; } catch (Throwable $x) { $got = 'closed'; } Auth::forgetGuards(); session()->flush(); $q = Request::create('/invite/nobody99', 'GET'); $q->setLaravelSession(session()->driver()); is('an unknown link', 404, $app->handle($q)->getStatusCode());

    // Steps.
    $set(['friend' => 0.0]); $code2 = config('settings.default_currency'); $s1 = Step::create(['title' => 'Good friend', 'friends' => 2, 'percent' => 20, 'gift' => 5]); $s2 = Step::create(['title' => 'Best <b>friend', 'friends' => 3, 'percent' => 5]); $h = $person(); $hl = Friends::link($h); $hg = fn () => (float) ($h->credits()->where('currency_code', $code2)->value('amount') ?? 0);
    $i1 = $pay($friend($h), 10); is('a bill alone is no friend yet', [0, 10.0], [Steps::friends($hl), Friends::percent($hl)]); $later(); is('one', [1, 1.0], [Steps::friends($hl), $hg()]); $i2 = $pay($friend($h), 10); is('still the old part', 1.0, $of($i2)->amount); $later(); is('reached: gift', [2, 7.0, 20.0], [Steps::friends($hl), $hg(), Friends::percent($hl)]); Steps::look($hl); Steps::look($hl); is('once', 7.0, $hg());
    $i3 = $pay($friend($h), 10); is('the higher part', 2.0, $of($i3)->amount); $later(); is('a step never lowers it', [3, 20.0, 9.0], [Steps::friends($hl), Friends::percent($hl), $hg()]); $s1->update(['friends' => 50]); Steps::look($hl); is('a changed step takes nothing', 9.0, $hg()); $s1->update(['friends' => 2]);
    $refund($i3, 10); is('two stay', [2, 7.0], [Steps::friends($hl), $hg()]); $refund($i2, 10); is('the gift goes with them', [1, 1.0, 10.0], [Steps::friends($hl), $hg(), Friends::percent($hl)]); $i4 = $pay($friend($h), 10); $later(); is('and comes again', [2, 7.0], [Steps::friends($hl), $hg()]);
    $own = $person(); Friends::link($own)->update(['percent' => 15]); foreach ([1, 2, 3] as $n) $pay($friend($own), 10); $later(); is('own terms have no steps', [15.0, 4.5, null], [Friends::percent(Friends::link($own)), (float) $own->credits()->where('currency_code', $code)->value('amount'), Steps::show(Friends::link($own))]);
    is('shown', [2, 'Best <b>friend', 66], [Steps::show($hl)['friends'], Steps::show($hl)['next']->title, Steps::show($hl)['part']]); $w = Livewire::actingAs($h)->test(Mine::class); has('text is text', 'Best &lt;b&gt;friend', $w->html()); has('bar', 'aria-valuenow="66"', $w->html()); foreach (['en', 'ar', 'de', 'es', 'fr', 'ru', 'zh'] as $t) { app()->setLocale($t); has("steps in $t", 'bxfriends::t.', Livewire::actingAs($h)->test(Mine::class)->html(), false); } app()->setLocale('en');

    // An ending of one's own.
    no('not when it is off', 'code_off', fn () => Friends::rename($h, 'cedar')); $set(['own' => true]); foreach (['ab', '-abc', 'abc-', 'a b c', 'käse', '../etc', str_repeat('a', 31)] as $x) no("bad end $x", 'code_bad', fn () => Friends::rename($h, $x)); $un = 'cedar-'.Str::lower(Str::random(6)); $was = $hl->code; Friends::rename($h, Str::upper($un)); is('renamed', [$un, $hl->id, null], [$hl->fresh()->code, Friends::find($un)?->id, Friends::find($was)]); no('taken', 'code_taken', fn () => Friends::rename($person(), $un));
    $w = Livewire::actingAs($h)->test(Mine::class)->set('code', 'No Good')->call('save'); is('said in the form', __('bxfriends::t.code_bad'), $w->errors()->first('code')); $w->set('code', $un.'2')->call('save'); is('by the form', [$un.'2', false], [$hl->fresh()->code, $w->errors()->any()]); foreach ([3, 4, 5] as $n) Friends::rename($h, $un.$n); no('not without end', 'code_often', fn () => Friends::rename($h, $un.'9')); $set();

    // Own page.
    $w = Livewire::actingAs($a)->test(Mine::class); has('link', $l->code, $w->html()); has('no address of a friend', '@example.com', $w->html(), false); $w->set('name', str_repeat('x', 41))->call('save'); is('too long', true, $w->errors()->has('name')); $w->set('name', 'Ann')->call('save'); is('name', 'Ann', $l->fresh()->name); $w->set('where', 'my bank')->set('currency', $code)->call('ask'); is('no partner', __('bxfriends::t.no_partner'), $w->errors()->first('currency')); $set(['least' => 5.0]); $i = $pay($f, 100); $later(); $w = Livewire::actingAs($p)->test(Mine::class); is('its currency', $code, $w->get('currency')); $w->call('ask'); is('where to', true, $w->errors()->has('where')); $w->set('where', 'my bank')->call('ask'); is('asked', 'asked', $of($i)->state); has('stands there', __('bxfriends::t.payout_asked'), $w->html()); $l->update(['is_on' => false]); has('off', __('bxfriends::t.off'), Livewire::actingAs($a)->test(Mine::class)->html()); $l->update(['is_on' => true]);

    // The team.
    $o = Payout::where('user_id', $p->id)->where('state', 'asked')->first(); Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin')); $helper = $person(Role::create(['name' => 't'.Str::random(5), 'permissions' => ['admin.bxfriends.view', 'admin.bxfriends.update']])->id); foreach ([[$chief, true, true], [$helper, true, false], [$a, false, false]] as $n => [$u, $see, $may]) { Auth::login($u); is("team $n", [$see, $may], [LinkResource::canViewAny(), $u->can('update', $o)]); }
    Auth::login($helper); $page = PayoutResource\Pages\ManagePayouts::class; has('where to is hidden from helpers', 'my bank', Livewire::test($page)->html(), false); Auth::login($chief); has('and seen by who pays', 'my bank', Livewire::test($page)->html()); $do = function (string $page, string $what, $row, array $with = []) { $x = Livewire::test($page)->mountTableAction($what, $row->fresh()); foreach ($with as $k => $v) $x->set("mountedActions.0.data.$k", $v); return $x->callMountedAction()->errors()->toArray(); }; is('why is needed', true, $do($page, 'refuse', $o) !== []); $do($page, 'paid', $o, ['note' => 'Sent']); is('paid', ['paid', 'Sent'], [$o->fresh()->state, $o->fresh()->note]);
    $page = EarningResource\Pages\ManageEarnings::class; $f = $friend($a); $at($f, '192.0.2.7'); $set(); $i = $pay($f, 100); $later(); is('badge', '2', EarningResource::getNavigationBadge()); has('says why', 'same internet connection', Livewire::test($page)->html()); $do($page, 'refuse', $of($i, 'friend')); is('refused', 'refused', $of($i, 'friend')->state); $do($page, 'give', $of($i)); is('given', 'given', $of($i)->state);
    $page = LinkResource\Pages\ManageLinks::class; $q = $person(); $make = function (array $with) use ($page) { $x = Livewire::test($page)->mountAction('create'); foreach ($with as $k => $v) $x->set("mountedActions.0.data.$k", $v); return array_keys($x->callMountedAction()->errors()->toArray()); }; is('bad end', true, $make(['user_id' => $q->id, 'code' => 'No Good']) !== []); is('taken', true, $make(['user_id' => $q->id, 'code' => $l->code]) !== []); is('has one', true, $make(['user_id' => $a->id, 'code' => 'other-one']) !== []); is('new partner', [], $make(['user_id' => $q->id, 'code' => 'mira-plays', 'percent' => 25, 'bills' => 0, 'is_partner' => true])); is('found', $q->id, Friends::find('mira-plays')?->user_id); has('list', 'mira-plays', Livewire::test($page)->html()); is('one with people stays', [false, true], [$chief->can('delete', $l), $chief->can('delete', Friends::find('mira-plays'))]); Filament\Facades\Filament::setCurrentPanel(null);

    $page = StepResource\Pages\ManageSteps::class; is('a step needs something', true, $make2 = (function () use ($page) { $x = Livewire::test($page)->mountAction('create'); foreach (['title' => 'X', 'friends' => 9] as $k => $v) $x->set("mountedActions.0.data.$k", $v); return $x->callMountedAction()->errors()->isNotEmpty(); })()); $x = Livewire::test($page)->mountAction('create'); foreach (['title' => 'Nine', 'friends' => 9, 'gift' => 3] as $k => $v) $x->set("mountedActions.0.data.$k", $v); $x->callMountedAction(); is('step made', [3.0, null], [Step::firstWhere('friends', 9)?->gift, Step::firstWhere('friends', 9)?->percent]); has('steps listed', 'Nine', Livewire::test($page)->html()); is('may go', [true, false], [$chief->can('delete', Step::firstWhere('friends', 9)), $a->can('delete', Step::firstWhere('friends', 9))]);

    // Guard asks.
    $set(['least' => 5.0]); $pay(Person::whereIn('link_id', Link::where('user_id', $p->id)->select('id'))->first()->user, 100); $later(); Book::ask($p, $code, 'secret bank'); has('in the file', 'secret bank', json_encode(Event::dispatch('bxguard.data', [$p]))); Event::dispatch('bxguard.forget', [$p, $p->email]); is('forgotten', [0, 0, 0], [Link::where('user_id', $p->id)->count(), Earning::where('user_id', $p->id)->count(), Payout::where('user_id', $p->id)->count()]);

    foreach (['en', 'ar', 'de', 'es', 'fr', 'ru', 'zh'] as $t) { app()->setLocale($t); Auth::login($a); $h = Livewire::actingAs($a)->test(Mine::class)->html(); Auth::logout(); $h .= Livewire::test(Invited::class, ['code' => $l->code])->html(); has("pages in $t", 'bxfriends::t.', $h, false); } app()->setLocale('en'); Carbon::setTestNow();
} catch (Throwable $e) {
    $bad++; echo 'BROKE  '.$e::class.': '.Str::limit($e->getMessage(), 600).' at '.$e->getFile().':'.$e->getLine()."\n".Str::limit($e->getTraceAsString(), 900)."\n";
} finally {
    while (DB::transactionLevel()) DB::rollBack();
}
echo "$good right, $bad wrong\n"; exit($bad ? 1 : 0);
