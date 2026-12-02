<x-customer.layout :title="'Ticket #'.$ticket['number']" active="support" :customer="$customer">
    <div class="wrap flex flex-col gap-[18px] pb-16 pt-7">
        <a href="{{ route('customer.support.index') }}" class="inline-flex min-h-9 items-center gap-1.5 self-start text-sm font-semibold text-body hover:text-ink"><x-customer.icon name="arrow-left" :size="16" />All tickets</a>

        @error('support')<p role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">{{ $message }}</p>@enderror

        <div class="flex flex-wrap items-start gap-5">
            <section class="flex min-w-0 flex-[999_1_600px] flex-col overflow-hidden rounded-[22px] border border-line bg-white">
                <header class="flex flex-col gap-1.5 border-b border-line px-6 py-5">
                    <h1 class="text-[22px] font-extrabold tracking-[-0.02em]">{{ $ticket['subject'] }}</h1>
                    <span class="text-sm text-muted">#{{ $ticket['number'] }}@if ($ticket['created_at']) · Opened {{ $ticket['created_at']->inDisplayTimezone()->format('M j, g:i A') }}@endif</span>
                </header>

                <div role="log" aria-label="Conversation" class="flex flex-col gap-5 bg-canvas p-6">
                    @forelse ($messages as $message)
                        @php $time = $message['sent_at']?->inDisplayTimezone()->format('M j, g:i A'); @endphp
                        @if ($message['role'] === 'system')
                            <div class="flex items-center gap-3 rounded-[14px] border border-dashed border-line-strong bg-white px-4 py-3 text-sm text-body"><x-customer.icon name="help" :size="18" class="flex-none text-brand" />{{ $message['message'] }}</div>
                        @elseif ($message['role'] === 'customer')
                            <div class="flex flex-row-reverse items-start gap-3" @if ($loop->last) id="latest" @endif>
                                <x-customer.avatar :initials="$customer['initials']" :src="$customer['avatar_url']" tone="blue" :size="38" />
                                <div class="flex max-w-[80%] flex-col items-end gap-1">
                                    <div class="whitespace-pre-line rounded-[18px_18px_4px_18px] bg-brand px-4 py-3.5 text-[15px] leading-[1.55] text-white">{{ $message['message'] }}</div>
                                    <span class="text-xs text-muted">You{{ $time ? ' · '.$time : '' }}</span>
                                </div>
                            </div>
                        @else
                            <div class="flex items-start gap-3" @if ($loop->last) id="latest" @endif>
                                <span class="grid size-[38px] flex-none place-items-center rounded-full bg-ink text-white"><x-customer.icon name="logo" :size="18" class="[stroke-width:2.2]" /></span>
                                <div class="flex max-w-[80%] flex-col gap-1">
                                    <div class="whitespace-pre-line rounded-[18px_18px_18px_4px] border border-line bg-white px-4 py-3.5 text-[15px] leading-[1.55]">{{ $message['message'] }}</div>
                                    <span class="text-xs text-muted">{{ $message['sender'] ?: 'Support' }} · Grab A Hand support{{ $time ? ' · '.$time : '' }}</span>
                                </div>
                            </div>
                        @endif
                    @empty
                        <p class="text-center text-sm text-body">No messages yet.</p>
                    @endforelse
                </div>

                @if ($ticket['is_done'])
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-6 py-[18px]">
                        <span class="text-sm text-body">This ticket was marked resolved. Still need help?</span>
                        <form method="POST" action="{{ route('customer.support.reopen', $ticket['id']) }}">
                            @csrf
                            <button type="submit" class="btn-outline min-h-11 px-4 text-sm">Reopen ticket</button>
                        </form>
                    </div>
                @else
                    <form method="POST" action="{{ route('customer.support.reply', $ticket['id']) }}" class="flex flex-col gap-3 border-t border-line px-6 py-[18px]">
                        @csrf
                        <x-customer.field label="Reply" name="message" type="textarea" rows="3" maxlength="5000" placeholder="Write your message" required />
                        <button type="submit" class="btn-cta min-h-12 self-end px-6">Send</button>
                    </form>
                @endif
            </section>

            <aside class="flex min-w-0 flex-[1_1_280px] flex-col gap-3.5">
                <section class="card flex flex-col gap-3.5 p-5">
                    <span class="eyebrow">Ticket details</span>
                    <dl class="grid grid-cols-[auto_1fr] gap-x-3.5 gap-y-2.5 text-sm">
                        <dt class="text-muted">Status</dt><dd class="text-right"><x-customer.status-pill :tone="$ticket['tone']" :label="$ticket['status']" /></dd>
                        <dt class="text-muted">Priority</dt><dd class="text-right font-semibold">{{ Str::ucfirst($ticket['priority']) }}</dd>
                        <dt class="text-muted">Booking</dt>
                        <dd class="text-right">
                            @if ($booking)
                                <a href="{{ route('customer.bookings.show', $booking) }}" class="link font-bold">#{{ $booking }}</a>
                            @else
                                <span class="font-semibold">#{{ $ticket['booking_id'] }}</span>
                            @endif
                        </dd>
                        @if ($ticket['booking_title'])
                            <dt class="text-muted">Service</dt><dd class="text-right font-semibold">{{ $ticket['booking_title'] }}</dd>
                        @endif
                    </dl>
                </section>
                <p class="rounded-2xl bg-brand-tint p-[18px] text-sm leading-[1.55] text-brand-deep">Replies from our team show up here and in the Grab A Hand app. Refresh the page to see new messages.</p>
            </aside>
        </div>
    </div>
</x-customer.layout>
