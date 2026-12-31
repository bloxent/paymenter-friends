@use('Paymenter\Extensions\Others\BloxentFriends\Friends')
@php
    $money = fn ($amount, string $code): string => (string) new \App\Classes\Price(['price' => $amount, 'currency' => \App\Models\Currency::find($code)]);
    $url = route('bxfriends.invited', $one->code);
    $bills = Friends::bills($one);
@endphp
<div class="bx bx-page">
    @include('bxfriends::kit')
    <h1 class="bx-title">{{ __('bxfriends::t.menu') }}</h1>
    <div class="bx-two">
        <div class="bx-stack">
            <section class="bx-box bx-stack">
                @if ($one->is_on)
                    <div class="bx-stack is-close"><h2 class="bx-head">{{ __('bxfriends::t.link') }}</h2>
                        <p>{{ __($bills ? 'bxfriends::t.you_get' : 'bxfriends::t.you_get_all', ['percent' => Friends::percent($one), 'bills' => $bills]) }}@if (Friends::$set['friend'] > 0) {{ __('bxfriends::t.they_get', ['percent' => Friends::$set['friend']]) }}@endif</p></div>
                    <div class="bx-in bx-row is-apart" x-data="{ done: false }"><span dir="ltr" style="overflow-wrap: anywhere; user-select: all; min-width: 0">{{ $url }}</span>
                        <button type="button" class="bx-link" @click="navigator.clipboard?.writeText(@js($url)).then(() => { done = true; setTimeout(() => done = false, 2000) })" x-text="done ? @js(__('bxfriends::t.copied')) : @js(__('bxfriends::t.copy'))">{{ __('bxfriends::t.copy') }}</button></div>
                    <form wire:submit="save" class="bx-stack is-close"><x-form.input name="name" :label="__('bxfriends::t.name')" wire:model="name" maxlength="40" /><div class="bx-row is-apart"><p class="bx-quiet">{{ __('bxfriends::t.name_about') }}</p><button type="submit" class="bx-link">{{ __('bxfriends::t.save') }}</button></div></form>
                @else <p>{{ __('bxfriends::t.off') }}</p> @endif
            </section>
            <section class="bx-box bx-stack">
                <h2 class="bx-head">{{ __('bxfriends::t.earned') }}</h2>
                @if ($rows->isEmpty()) <p class="bx-quiet">{{ __('bxfriends::t.nothing_yet') }}</p>
                @else
                    <ul class="bx-list">@foreach ($rows as $row) <li class="bx-row is-apart" wire:key="earning-{{ $row->id }}">
                        <div class="bx-stack" style="gap: .25rem"><span>{{ __($row->side === 'inviter' ? 'bxfriends::t.from_friend' : 'bxfriends::t.from_first') }} <span class="bx-quiet" style="margin-inline-start: .4rem">{{ $row->created_at->isoFormat('LL') }}</span></span>
                            <span class="bx-state {{ ['given' => 'is-good', 'paid' => 'is-good', 'ready' => 'is-good', 'waiting' => 'is-wait', 'look' => 'is-wait', 'asked' => 'is-wait'][$row->state] ?? 'is-bad' }}">{{ __("bxfriends::t.is_$row->state", ['day' => $row->due_at->isoFormat('LL')]) }}</span></div>
                        <b>{{ $money($row->amount, $row->currency_code) }}</b></li> @endforeach</ul>
                    {{ $rows->links() }}
                @endif
            </section>
        </div>
        <div class="bx-stack">
            <section class="bx-box"><dl class="bx-facts">
                <div><dt>{{ __('bxfriends::t.visits') }}</dt><dd>{{ $one->visits }}</dd></div>
                <div><dt>{{ __('bxfriends::t.accounts') }}</dt><dd>{{ $came }}</dd></div>
                <div><dt>{{ __('bxfriends::t.bought') }}</dt><dd>{{ $bought }}</dd></div>
                <div><dt>{{ __('bxfriends::t.got') }}</dt><dd>@forelse ($got as $code => $amount) <div>{{ $money($amount, $code) }}</div> @empty 0 @endforelse</dd></div>
            </dl></section>
            @if ($ready->isNotEmpty() || $partner)
                <section class="bx-box bx-stack">
                    <h2 class="bx-head">{{ __('bxfriends::t.is_ready') }}</h2>
                    @if ($ready->isEmpty()) <p class="bx-quiet">{{ __('bxfriends::t.nothing') }}</p>
                    @else
                        <x-form.select name="currency" :label="__('bxfriends::t.amount')" wire:model="currency">@foreach ($ready as $code => $amount) <option value="{{ $code }}">{{ $money($amount, $code) }}</option> @endforeach</x-form.select>
                        <button type="button" class="bx-link bx-fit" wire:click="credit" wire:loading.attr="disabled">{{ __('bxfriends::t.to_credit') }}</button>
                        @if ($partner)
                            <form wire:submit="ask" class="bx-stack"><x-form.textarea name="where" :label="__('bxfriends::t.where')" wire:model="where" rows="3" maxlength="500" />
                                <p class="bx-quiet">{{ __('bxfriends::t.where_about', ['least' => Friends::$set['least']]) }}</p>
                                <div class="bx-fit"><x-button.primary type="submit" wire:loading.attr="disabled">{{ __('bxfriends::t.ask') }}</x-button.primary></div></form>
                        @endif
                    @endif
                    @if ($payouts->isNotEmpty())
                        <ul class="bx-list">@foreach ($payouts as $row) <li class="bx-stack" style="gap: .25rem"><div class="bx-row is-apart"><span class="bx-state {{ ['paid' => 'is-good', 'asked' => 'is-wait'][$row->state] ?? 'is-bad' }}">{{ __("bxfriends::t.payout_$row->state") }}</span><b>{{ $money($row->amount, $row->currency_code) }}</b></div>@if ($row->note) <p class="bx-quiet"><bdi>{{ $row->note }}</bdi></p> @endif</li> @endforeach</ul>
                    @endif
                </section>
            @endif
        </div>
    </div>
</div>
