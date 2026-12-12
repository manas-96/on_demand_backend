@props(['active' => 'none', 'customer' => null])
@php
    // Guests get the marketing sections of the home page; signed-in customers get their own pages.
    $nav = $customer
        ? [
            'services' => ['Services', route('customer.services.index')],
            'bookings' => ['My bookings', route('customer.bookings.index')],
            'support' => ['Help', route('customer.support.index')],
        ]
        : [
            'services' => ['Services', route('customer.services.index')],
            'how' => ['How it works', route('customer.home').'#how-it-works'],
            'why' => ['Why Grab A Hand?', route('customer.home').'#why-grab-a-hand'],
            'pros' => ['For professionals', route('customer.home').'#for-professionals'],
        ];
@endphp
<div class="bg-ink text-[13px] text-line-strong">
    <div class="wrap flex min-h-9 items-center justify-between gap-4 py-1.5">
        <span class="flex items-center gap-2"><x-customer.icon name="shield-check" :size="15" class="text-sky" />A clearer, easier way to manage home service requests</span>
        <span class="hidden text-subtle md:inline">Small deposit to book · approve the quote before work starts</span>
    </div>
</div>
<header x-data="{ open: false }" class="sticky top-0 z-30 border-b border-line bg-white/95 backdrop-blur">
    <div class="wrap flex flex-wrap items-center gap-5 py-3">
        <a href="{{ route('customer.home') }}" aria-label="Grab A Hand home" class="flex min-h-11 items-center gap-2.5 text-ink">
            <span class="grid size-[38px] place-items-center rounded-[11px] bg-cta text-white">
                <x-customer.icon name="logo" :size="22" class="[stroke-width:2.2]" />
            </span>
            <span class="text-[19px] font-extrabold tracking-tight">Grab A Hand</span>
        </a>

        <button type="button" class="press ml-auto grid size-11 place-items-center rounded-xl border border-line text-slate-700 lg:hidden" x-on:click="open = !open" x-bind:aria-expanded="open" aria-controls="site-nav" aria-label="Menu">
            <x-customer.icon name="menu" />
        </button>

        <div id="site-nav" class="hidden w-full flex-col gap-3 pb-2 lg:flex lg:w-auto lg:flex-1 lg:flex-row lg:items-center lg:gap-5 lg:pb-0" x-bind:class="open ? '!flex' : ''">
            <nav aria-label="Main" class="flex flex-1 flex-col gap-1 lg:flex-row lg:justify-center lg:gap-2">
                @foreach ($nav as $key => [$label, $href])
                    <a href="{{ $href }}" @if ($active === $key) aria-current="page" @endif x-on:click="open = false"
                       @class([
                           'inline-flex min-h-11 items-center rounded-[10px] px-3 text-[15px] font-semibold transition-colors',
                           'text-cta' => $active === $key,
                           'text-body hover:bg-canvas hover:text-ink' => $active !== $key,
                       ])>{{ $label }}</a>
                @endforeach
            </nav>

            @if ($customer)
                <div class="flex flex-wrap items-center gap-2.5">
                    @php $unread = $customer['unread_notifications'] ?? 0; @endphp
                    <a href="{{ route('customer.notifications.index') }}" aria-label="Notifications{{ $unread ? ', '.$unread.' unread' : '' }}" class="relative grid size-11 place-items-center rounded-xl border border-line text-slate-700 hover:bg-canvas">
                        <x-customer.icon name="bell" />
                        @if ($unread)
                            <span class="absolute right-[9px] top-2 size-[9px] rounded-full border-2 border-white bg-accent"></span>
                        @endif
                    </a>
                    <a href="{{ route('customer.profile.edit') }}" aria-label="Your account" class="flex min-h-11 items-center gap-2.5 rounded-full border border-line py-1 pl-1 pr-3 text-ink hover:bg-canvas">
                        <x-customer.avatar :initials="$customer['initials']" :src="$customer['avatar_url'] ?? null" tone="blue" :size="34" />
                        <span class="text-sm font-semibold">{{ $customer['first_name'] }}</span>
                    </a>
                    <a href="{{ route('customer.services.index') }}" class="btn-cta min-h-11 px-[18px] text-[15px]">Book a service<x-customer.icon name="arrow-right" :size="17" /></a>
                </div>
            @else
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('customer.login') }}" class="inline-flex min-h-11 items-center rounded-xl px-4 text-[15px] font-semibold text-ink hover:bg-canvas">Log in</a>
                    <a href="{{ route('customer.services.index') }}" class="btn-cta min-h-11 px-[18px] text-[15px]">Book a service<x-customer.icon name="arrow-right" :size="17" /></a>
                </div>
            @endif
        </div>
    </div>
</header>
