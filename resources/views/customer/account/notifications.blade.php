@php
    $kinds = [
        'quote' => ['receipt', 'bg-amber-100 text-amber-800'],
        'message' => ['chat', 'bg-brand-tint text-brand-dark'],
        'pro' => ['user', 'bg-brand-tint text-brand-dark'],
        'done' => ['check', 'bg-green-100 text-green-800'],
        'payment' => ['card', 'bg-hairline text-slate-700'],
    ];
@endphp
<x-customer.account-shell title="Notifications" active="none" section="notifications" :customer="$customer">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1.5">
            <h1 class="text-[clamp(28px,3vw,34px)] font-extrabold tracking-[-0.03em]">Notifications</h1>
            <p class="text-[15px] text-body">{{ $unreadCount ? 'You have '.$unreadCount.' unread '.Str::plural('update', $unreadCount).'.' : 'No unread updates.' }}</p>
        </div>
        @if ($unreadCount)
            <form method="POST" action="{{ route('customer.notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn-outline min-h-11 px-4 text-sm">Mark all as read</button>
            </form>
        @endif
    </div>

    <nav aria-label="Filter" class="flex gap-1 self-start rounded-[14px] bg-line p-1">
        @foreach (['all' => 'All', 'unread' => 'Unread ('.$unreadCount.')'] as $key => $label)
            <a href="{{ route('customer.notifications.index', $key === 'all' ? [] : ['filter' => $key]) }}" @if ($filter === $key) aria-current="page" @endif
               @class(['press flex min-h-10 items-center rounded-[10px] px-[18px] text-sm font-bold', 'bg-white text-ink' => $filter === $key, 'text-body hover:text-ink' => $filter !== $key])>{{ $label }}</a>
        @endforeach
    </nav>

    <section class="card overflow-hidden">
        @forelse ($notifications as $notification)
            @php [$icon, $tone] = $kinds[$notification['kind']] ?? $kinds['pro']; @endphp
            <a href="{{ $notification['href'] }}" @class(['row-hover flex items-start gap-4 border-b border-hairline px-[22px] py-[18px] text-ink last:border-b-0', 'bg-brand-wash' => $notification['unread']])>
                <span class="grid size-11 flex-none place-items-center rounded-xl {{ $tone }}"><x-customer.icon :name="$icon" /></span>
                <span class="flex min-w-0 flex-1 flex-col gap-1">
                    <span @class(['text-[15px]', 'font-bold' => $notification['unread'], 'font-semibold' => ! $notification['unread']])>{{ $notification['title'] }}</span>
                    <span class="text-sm leading-normal text-body">{{ $notification['body'] }}</span>
                    <span class="text-xs text-muted">{{ $notification['time'] }}</span>
                </span>
                @if ($notification['unread'])
                    <span role="img" aria-label="Unread" class="mt-1.5 size-2.5 flex-none rounded-full bg-brand"></span>
                @endif
            </a>
        @empty
            <div class="flex flex-col items-center gap-2.5 px-6 py-14 text-center">
                <span class="grid size-14 place-items-center rounded-full bg-brand-tint text-brand"><x-customer.icon name="bell" :size="26" /></span>
                <span class="font-bold">You're all caught up</span>
                <span class="text-sm text-body">New updates about your bookings will show up here.</span>
            </div>
        @endforelse
    </section>
</x-customer.account-shell>
