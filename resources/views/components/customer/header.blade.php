@props(['active' => 'none', 'customer' => null])
@php
    $nav = [
        'home' => ['Home', route('customer.home')],
        'services' => ['Services', route('customer.services.index')],
        'bookings' => ['My bookings', route('customer.bookings.index')],
        'support' => ['Help', route('customer.support.index')],
    ];
@endphp
<header x-data="{ open: false }" class="border-b border-line bg-white">
    <div class="wrap flex flex-wrap items-center gap-5 py-3">
        <a href="{{ route('customer.home') }}" aria-label="Grab A Hand home" class="flex min-h-11 items-center gap-2.5 text-ink">
            <span class="grid size-[38px] place-items-center rounded-[11px] bg-brand text-white">
                <x-customer.icon name="logo" :size="22" class="[stroke-width:2.2]" />
            </span>
            <span class="text-[19px] font-extrabold tracking-tight">Grab A Hand</span>
        </a>

        <button type="button" class="press ml-auto grid size-11 place-items-center rounded-xl border border-line text-slate-700 md:hidden" x-on:click="open = !open" x-bind:aria-expanded="open" aria-controls="site-nav" aria-label="Menu">
            <x-customer.icon name="menu" />
        </button>

        <div id="site-nav" class="hidden w-full flex-col gap-3 md:flex md:w-auto md:flex-1 md:flex-row md:items-center md:gap-5" x-bind:class="open ? '!flex' : ''">
            <nav aria-label="Main" class="flex flex-1 flex-col gap-1 md:flex-row md:flex-wrap">
                @foreach ($nav as $key => [$label, $href])
                    <a href="{{ $href }}" @if ($active === $key) aria-current="page" @endif
                       @class([
                           'inline-flex min-h-11 items-center rounded-[10px] px-3.5 text-[15px] font-semibold transition-colors',
                           'bg-brand-tint text-brand-dark' => $active === $key,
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
                            <span class="absolute right-[9px] top-2 size-[9px] rounded-full border-2 border-white bg-cta"></span>
                        @endif
                    </a>
                    <a href="{{ route('customer.profile.edit') }}" aria-label="Your account" class="flex min-h-11 items-center gap-2.5 rounded-full border border-line py-1 pl-1 pr-3 text-ink hover:bg-canvas">
                        <span class="grid size-[34px] place-items-center rounded-full bg-brand-tint text-[13px] font-extrabold text-brand-dark">{{ $customer['initials'] }}</span>
                        <span class="text-sm font-semibold">{{ $customer['first_name'] }}</span>
                    </a>
                    <a href="{{ route('customer.services.index') }}" class="btn-cta min-h-11 px-[18px] text-[15px]">Book a service</a>
                </div>
            @else
                <div class="flex items-center gap-2">
                    <a href="{{ route('customer.login') }}" class="inline-flex min-h-11 items-center rounded-xl px-4 text-[15px] font-semibold text-ink hover:bg-canvas">Log in</a>
                    <a href="{{ route('customer.register') }}" class="btn-cta min-h-11 px-[18px] text-[15px]">Sign up</a>
                </div>
            @endif
        </div>
    </div>
</header>
