@props(['active' => 'bookings', 'customer'])
@php
    $items = [
        'bookings' => ['My bookings', 'clipboard', route('customer.bookings.index')],
        'notifications' => ['Notifications', 'bell', route('customer.notifications.index')],
        'addresses' => ['Saved addresses', 'pin', route('customer.addresses.index')],
        'profile' => ['Profile & security', 'user', route('customer.profile.edit')],
        'support' => ['Help & support', 'help', route('customer.support.index')],
    ];
    $unread = $customer['unread_notifications'] ?? 0;
@endphp
<aside class="card flex w-full flex-col gap-1.5 p-4">
    <div class="mb-2 flex items-center gap-3 border-b border-line px-2 pb-4 pt-2">
        <span class="grid size-[46px] flex-none place-items-center rounded-full bg-brand-tint font-extrabold text-brand-dark">{{ $customer['initials'] }}</span>
        <div class="flex min-w-0 flex-col gap-0.5">
            <span class="font-bold">{{ $customer['name'] }}</span>
            <span class="truncate text-[13px] text-muted">{{ $customer['email'] }}</span>
        </div>
    </div>
    <nav aria-label="Account" class="flex flex-col gap-1">
        @foreach ($items as $key => [$label, $icon, $href])
            <a href="{{ $href }}" @if ($active === $key) aria-current="page" @endif
               @class([
                   'flex min-h-[46px] items-center gap-3 rounded-xl px-3 text-[15px] font-semibold transition-colors',
                   'bg-brand-tint text-brand-dark' => $active === $key,
                   'text-slate-700 hover:bg-canvas' => $active !== $key,
               ])>
                <x-customer.icon :name="$icon" />
                <span class="flex-1">{{ $label }}</span>
                @if ($key === 'notifications' && $unread)
                    <span class="grid h-[22px] min-w-[22px] place-items-center rounded-full bg-cta px-[7px] text-xs font-bold text-white">{{ $unread }}</span>
                @endif
            </a>
        @endforeach
    </nav>
    <div class="my-2 h-px bg-line"></div>
    <form method="POST" action="{{ route('customer.logout') }}">
        @csrf
        <button type="submit" class="flex min-h-[46px] w-full cursor-pointer items-center gap-3 rounded-xl px-3 text-[15px] font-semibold text-red-700 hover:bg-red-50">
            <x-customer.icon name="logout" />Log out
        </button>
    </form>
</aside>
