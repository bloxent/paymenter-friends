<div class="bx bx-page">
    @include('bxfriends::kit')
    <div class="bx-box bx-stack bx-text" style="margin-inline: auto; width: 100%">
        <h1 class="bx-title">{{ $link->name ? __('bxfriends::t.invites', ['name' => "\u{2068}$link->name\u{2069}"]) : __('bxfriends::t.invites_you') }}</h1>
        @if (\Paymenter\Extensions\Others\BloxentFriends\Friends::$set['friend'] > 0)
            <p style="font-size: 1.15rem">{{ __('bxfriends::t.friend_gets', ['percent' => \Paymenter\Extensions\Others\BloxentFriends\Friends::$set['friend']]) }}</p>
            <p class="bx-quiet">{{ __('bxfriends::t.friend_when', ['days' => \Paymenter\Extensions\Others\BloxentFriends\Friends::$set['wait']]) }}</p>
        @else <p>{{ __('bxfriends::t.friend_plain', ['shop' => config('app.name')]) }}</p> @endif
        @auth
            <p class="bx-in">{{ __('bxfriends::t.only_new') }}</p>
            <a class="bx-link bx-fit" href="{{ route('home') }}" wire:navigate>{{ __('bxfriends::t.look') }}</a>
        @else
            <div class="bx-row"><div class="bx-fit"><x-button.primary type="button" wire:click="yes" wire:loading.attr="disabled">{{ __('bxfriends::t.yes') }}</x-button.primary></div><a class="bx-link" href="{{ route('home') }}" wire:navigate>{{ __('bxfriends::t.look') }}</a></div>
            <p class="bx-quiet">{{ __('bxfriends::t.cookie', ['days' => \Paymenter\Extensions\Others\BloxentFriends\Friends::$set['keep']]) }}</p>
        @endauth
    </div>
</div>
