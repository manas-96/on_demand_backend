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
            <a href="{{ route('customer.notifications.show', $notification['id']) }}" @class(['row-hover flex items-start gap-4 border-b border-hairline px-[22px] py-[18px] text-ink last:border-b-0', 'bg-brand-wash' => $notification['unread']])>
                <span class="grid size-11 flex-none place-items-center rounded-xl {{ $notification['tone'] }}"><x-customer.icon :name="$notification['icon']" /></span>
                <span class="flex min-w-0 flex-1 flex-col gap-1">
                    <span @class(['text-[15px]', 'font-bold' => $notification['unread'], 'font-semibold' => ! $notification['unread']])>{{ $notification['title'] }}</span>
                    <span class="text-sm leading-normal text-body">{{ $notification['body'] }}</span>
                    <time datetime="{{ $notification['time_iso'] }}" class="text-xs text-muted">{{ $notification['time'] }}</time>
                </span>
                @if ($notification['unread'])
                    <span role="img" aria-label="Unread" class="mt-1.5 size-2.5 flex-none rounded-full bg-brand"></span>
                @endif
            </a>
        @empty
            <div class="flex flex-col items-center gap-2.5 px-6 py-14 text-center">
                <span class="grid size-14 place-items-center rounded-full bg-brand-tint text-brand"><x-customer.icon name="bell" :size="26" /></span>
                <span class="font-bold">{{ $filter === 'unread' ? 'You\'re all caught up' : 'No notifications yet' }}</span>
                <span class="text-sm text-body">Updates about your bookings will show up here.</span>
            </div>
        @endforelse
    </section>

    @if ($notifications->hasPages())
        <nav aria-label="Pages" class="flex items-center justify-between gap-3 text-sm">
            @if ($notifications->onFirstPage())
                <span class="text-muted">Showing {{ $notifications->firstItem() }}–{{ $notifications->lastItem() }} of {{ $notifications->total() }}</span>
            @else
                <a href="{{ $notifications->previousPageUrl() }}" class="btn-outline min-h-11 px-4"><x-customer.icon name="chevron-left" :size="16" />Newer</a>
            @endif
            @if ($notifications->hasMorePages())
                <a href="{{ $notifications->nextPageUrl() }}" class="btn-outline min-h-11 px-4">Older<x-customer.icon name="chevron-right" :size="16" /></a>
            @endif
        </nav>
    @endif
</x-customer.account-shell>
