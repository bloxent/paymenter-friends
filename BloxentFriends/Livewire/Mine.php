<?php

namespace Paymenter\Extensions\Others\BloxentFriends\Livewire;

use App\Livewire\Component;
use Closure;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;
use Paymenter\Extensions\Others\BloxentFriends\Book;
use Paymenter\Extensions\Others\BloxentFriends\Friends;
use Paymenter\Extensions\Others\BloxentFriends\Models\Earning;
use Paymenter\Extensions\Others\BloxentFriends\Models\Payout;
use Paymenter\Extensions\Others\BloxentFriends\Refused;
use Paymenter\Extensions\Others\BloxentFriends\Steps;

class Mine extends Component
{
    use WithPagination;

    #[Locked]
    public int $link;

    public string $name = '';

    public string $code = '';

    public string $where = '';

    public string $currency = '';

    public function mount(): void
    {
        $link = Friends::link(Auth::user());
        [$this->link, $this->name, $this->code] = [$link->id, (string) $link->name, $link->code];
        $this->currency = (string) Book::ready(Auth::user())->keys()->first();
    }

    public function save(): void
    {
        $this->validate(['name' => 'nullable|string|max:40'], [], ['name' => __('bxfriends::t.name')]);
        try {
            Friends::$set['own'] && Friends::rename(Auth::user(), $this->code);
        } catch (Refused $e) {
            $this->addError('code', __('bxfriends::t.'.$e->getMessage()));

            return;
        }
        $link = Friends::link(Auth::user());
        $link->update(['name' => trim($this->name) ?: null]);
        $this->code = $link->code;
        $this->notify(__('bxfriends::t.saved'));
    }

    public function credit(): void
    {
        $this->try(function (): void {
            Book::toCredit(Auth::user(), $this->currency);
            $this->notify(__('bxfriends::t.is_credit'));
        });
    }

    public function ask(): void
    {
        $this->validate(['where' => 'required|string|min:4|max:500'], [], ['where' => __('bxfriends::t.where')]);
        $this->try(function (): void {
            Book::ask(Auth::user(), $this->currency, $this->where);
            $this->reset('where');
            $this->notify(__('bxfriends::t.asked_done'));
        });
    }

    private function try(Closure $do): void
    {
        try {
            $do();
        } catch (Refused $e) {
            $this->addError('currency', __('bxfriends::t.'.$e->getMessage()));
        }
    }

    public function render()
    {
        $user = Auth::user();
        $link = Friends::link($user);
        $rows = fn () => Earning::where('user_id', $user->id);

        return view('bxfriends::mine', [
            'one' => $link, 'steps' => Steps::show($link), 'ready' => Book::ready($user), 'came' => $link->people()->count(), 'bought' => $link->people()->whereHas('earnings', fn ($query) => $query->where('side', 'inviter')->where('state', '!=', 'back'))->count(),
            'got' => $rows()->whereIn('state', ['given', 'paid', 'ready', 'asked'])->selectRaw('currency_code, sum(amount) as amount')->groupBy('currency_code')->pluck('amount', 'currency_code'),
            'rows' => $rows()->latest('id')->paginate(10), 'payouts' => Payout::where('user_id', $user->id)->latest('id')->limit(5)->get(), 'partner' => $link->is_partner && Friends::$set['least'] > 0,
        ])->layoutData(['title' => __('bxfriends::t.menu'), 'sidebar' => true]);
    }
}
