<?php

namespace Paymenter\Extensions\Others\BloxentFriends\Livewire;

use App\Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentFriends\Friends;
use Paymenter\Extensions\Others\BloxentFriends\Models\Link;

/** Where a link leads. Nothing is kept before somebody says yes. */
class Invited extends Component
{
    #[Locked]
    public string $code;

    public function mount(string $code): void
    {
        $link = Friends::find($code) ?? abort(404);
        $this->code = $link->code;
        if (Auth::id() !== $link->user_id && ! session("bxfriends.$link->id")) {
            session(["bxfriends.$link->id" => true]);
            Link::whereKey($link->id)->increment('visits');
        }
    }

    public function yes()
    {
        $link = Friends::find($this->code) ?? abort(404);
        if (Auth::check()) {
            return null;
        }
        Cookie::queue(Friends::COOKIE, $link->code, 60 * 24 * Friends::$set['keep']);

        return $this->redirect(route(config('settings.registration_disabled') ? 'home' : 'register'));
    }

    public function render()
    {
        return view('bxfriends::invited', ['link' => Friends::find($this->code) ?? abort(404)])->layoutData(['title' => __('bxfriends::t.invited')]);
    }
}
