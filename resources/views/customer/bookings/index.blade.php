<x-customer.account-shell title="My bookings" active="bookings" section="bookings" :customer="$customer" class="!gap-[22px]">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1.5">
            <h1 class="text-[clamp(28px,3vw,34px)] font-extrabold tracking-[-0.03em]">My bookings</h1>
            <p class="text-[15px] text-body">Track requests, approve quotes and pay balances.</p>
        </div>
        <a href="{{ route('customer.services.index') }}" class="btn-cta min-h-12 px-5"><x-customer.icon name="plus" :size="18" />New booking</a>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav aria-label="Booking status" class="flex max-w-full gap-1 overflow-x-auto rounded-[14px] bg-line p-1">
            @foreach ($tabs as $key => $item)
                <a href="{{ route('customer.bookings.index', array_filter(['tab' => $key === 'all' ? null : $key, 'q' => $search ?: null])) }}" @if ($tab === $key) aria-current="page" @endif
                   @class([
                       'press flex min-h-[42px] shrink-0 items-center gap-2 rounded-[10px] px-3 text-sm font-bold sm:px-4',
                       'bg-white text-ink shadow-[0_1px_3px_rgba(15,23,42,.12)]' => $tab === $key,
                       'text-body hover:text-ink' => $tab !== $key,
                   ])>{{ $item['label'] }}<span @class(['grid h-[22px] min-w-[22px] place-items-center rounded-full px-1.5 text-xs', 'bg-brand-tint' => $tab === $key, 'bg-line-strong' => $tab !== $key])>{{ $item['count'] }}</span></a>
            @endforeach
        </nav>
        <form method="GET" action="{{ route('customer.bookings.index') }}" role="search" class="flex-[0_1_280px]">
            @if ($tab !== 'all')
                <input type="hidden" name="tab" value="{{ $tab }}">
            @endif
            <label class="flex min-h-[46px] items-center gap-2.5 rounded-xl border border-line-strong bg-white px-3.5 text-muted focus-within:outline-2 focus-within:outline-brand">
                <x-customer.icon name="search" :size="18" />
                <input type="search" name="q" value="{{ $search }}" maxlength="100" aria-label="Search bookings" placeholder="Search by service or booking number" class="w-full min-w-0 bg-transparent text-sm text-ink outline-none">
            </label>
        </form>
    </div>

    <div class="flex flex-col gap-3.5">
        @forelse ($bookings as $booking)
            <article @class(['lift flex flex-wrap items-center gap-5 rounded-[20px] border bg-white p-[22px]', 'border-indigo-200' => $booking['primary'], 'border-line' => ! $booking['primary']])>
                <span class="grid size-[52px] flex-none place-items-center rounded-[14px] bg-brand-tint text-brand"><x-customer.icon :name="$booking['icon']" :size="24" /></span>
                <div class="flex min-w-0 flex-[1_1_260px] flex-col gap-1.5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-[17px] font-bold"><a href="{{ route('customer.bookings.show', $booking['reference']) }}" class="hover:underline">{{ $booking['title'] }}</a></h2>
                        <x-customer.status-pill :tone="$booking['tone']" :label="$booking['status']" />
                    </div>
                    <span class="text-[13px] text-muted">{{ $booking['category'] }} · #{{ $booking['reference'] }}</span>
                    <div class="mt-1 flex flex-wrap gap-x-[18px] gap-y-1.5 text-sm text-body">
                        <span class="inline-flex items-center gap-1.5"><x-customer.icon name="calendar" :size="16" />{{ $booking['when'] }}</span>
                        <span class="inline-flex min-w-0 items-center gap-1.5"><x-customer.icon name="pin" :size="16" class="flex-none" /><span class="truncate">{{ $booking['where'] }}</span></span>
                        <span class="inline-flex items-center gap-1.5"><x-customer.icon name="user" :size="16" />{{ $booking['pro'] }}</span>
                    </div>
                </div>
                <div class="ml-auto flex flex-none flex-col items-end gap-2.5">
                    <span class="text-[13px] text-body">{{ $booking['money'] }}</span>
                    <a href="{{ $booking['href'] }}" @class(['min-h-11 px-[18px] text-sm', 'btn-cta' => $booking['primary'], 'btn-outline' => ! $booking['primary']])>{{ $booking['action'] }}<x-customer.icon name="chevron-right" :size="16" /></a>
                </div>
            </article>
        @empty
            <div class="card flex flex-col items-center gap-3 px-6 py-14 text-center">
                <span class="grid size-14 place-items-center rounded-full bg-brand-tint text-brand"><x-customer.icon name="clipboard" :size="26" /></span>
                @if ($search !== '')
                    <span class="font-bold">No bookings match “{{ $search }}”</span>
                    <a href="{{ route('customer.bookings.index', $tab === 'all' ? [] : ['tab' => $tab]) }}" class="btn-outline mt-2 min-h-11 px-5 text-sm">Clear search</a>
                @else
                    <span class="font-bold">{{ $tab === 'all' ? 'No bookings yet' : 'No '.Str::lower($tabs[$tab]['label']).' bookings' }}</span>
                    <span class="text-sm text-body">When you book a service it will show up here.</span>
                    <a href="{{ route('customer.services.index') }}" class="btn-cta mt-2 min-h-11 px-5 text-sm">Browse services</a>
                @endif
            </div>
        @endforelse
    </div>

    @if ($bookings->hasPages())
        <nav aria-label="Pages" class="flex items-center justify-between gap-3 text-sm">
            @if ($bookings->onFirstPage())
                <span class="text-muted">Showing {{ $bookings->firstItem() }}–{{ $bookings->lastItem() }} of {{ $bookings->total() }}</span>
            @else
                <a href="{{ $bookings->previousPageUrl() }}" class="btn-outline min-h-11 px-4"><x-customer.icon name="chevron-left" :size="16" />Newer</a>
            @endif
            @if ($bookings->hasMorePages())
                <a href="{{ $bookings->nextPageUrl() }}" class="btn-outline min-h-11 px-4">Older<x-customer.icon name="chevron-right" :size="16" /></a>
            @endif
        </nav>
    @endif
</x-customer.account-shell>
