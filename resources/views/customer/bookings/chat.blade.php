{{--
    Booking chat. Messages will come from the shared Firestore chat (same as the apps);
    until that is wired client-side, the form posts to the booking chat route.
--}}
@php
    $pro = $booking['pro'];
    [$statusLabel, $statusTone] = $booking['status'];
@endphp
<x-customer.layout :title="'Chat with '.$pro['first_name']" active="bookings" :customer="$customer">
    <div class="wrap flex flex-col gap-[18px] pb-16 pt-7">
        <a href="{{ route('customer.bookings.show', $booking['reference']) }}" class="inline-flex min-h-9 items-center gap-1.5 self-start text-sm font-semibold text-body hover:text-ink"><x-customer.icon name="arrow-left" :size="16" />Back to booking</a>

        <div class="flex flex-wrap items-start gap-5">
            <section aria-label="Conversation with {{ $pro['name'] }}" class="flex h-[min(680px,calc(100vh-180px))] min-h-[460px] min-w-0 flex-[999_1_600px] flex-col overflow-hidden rounded-[22px] border border-line bg-white">
                <header class="flex items-center gap-3.5 border-b border-line px-5 py-4">
                    <span class="relative">
                        <x-customer.avatar :initials="$pro['initials']" :size="46" />
                        @if ($pro['online'])<span class="absolute bottom-0 right-0 size-3 rounded-full border-2 border-white bg-green-600"></span>@endif
                    </span>
                    <div class="flex flex-1 flex-col">
                        <span class="font-bold">{{ $pro['name'] }}</span>
                        <span @class(['text-[13px] font-semibold', 'text-green-700' => $pro['online'], 'text-muted' => ! $pro['online']])>{{ $pro['online'] ? 'Online' : 'Offline' }} · {{ $booking['title'] }} #{{ $booking['reference'] }}</span>
                    </div>
                    <a href="tel:{{ $pro['phone'] }}" aria-label="Call {{ $pro['name'] }}" class="btn-outline size-11"><x-customer.icon name="phone" /></a>
                </header>

                <div role="log" aria-live="polite" class="flex flex-1 flex-col gap-3.5 overflow-y-auto bg-canvas p-6" x-data x-init="$el.scrollTop = $el.scrollHeight">
                    <span class="self-center rounded-full bg-line px-3 py-1 text-xs font-semibold text-body">Today</span>
                    @foreach ($messages as $message)
                        <div @class(['flex max-w-[72%] flex-col gap-1', 'items-end self-end' => $message['mine'], 'items-start self-start' => ! $message['mine']])>
                            <div @class([
                                'border px-4 py-3 text-[15px] leading-normal',
                                'rounded-[18px_18px_4px_18px] border-brand bg-brand text-white' => $message['mine'],
                                'rounded-[18px_18px_18px_4px] border-line bg-white text-ink' => ! $message['mine'],
                            ])>{{ $message['text'] }}</div>
                            <span class="text-xs text-muted">{{ $message['time'] }}{{ $message['mine'] ? ' · You' : '' }}</span>
                        </div>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('customer.bookings.chat.send', $booking['reference']) }}" enctype="multipart/form-data" class="flex items-center gap-2.5 border-t border-line px-4 py-3.5">
                    @csrf
                    <label class="btn-outline size-[46px] flex-none text-body has-focus-visible:outline-2 has-focus-visible:outline-brand" aria-label="Attach photo">
                        <x-customer.icon name="paperclip" /><input type="file" name="photo" accept="image/*" class="sr-only">
                    </label>
                    <input type="text" name="message" aria-label="Message" placeholder="Type a message" autocomplete="off" required class="field min-h-[46px] min-w-0 flex-1 px-4">
                    <button type="submit" aria-label="Send" class="btn-cta size-[46px] flex-none"><x-customer.icon name="send" /></button>
                </form>
            </section>

            <aside class="flex min-w-0 flex-[1_1_280px] flex-col gap-3.5">
                <section class="card flex flex-col gap-3 p-5">
                    <span class="eyebrow">About this booking</span>
                    <span class="text-base font-bold">{{ $booking['title'] }} · {{ $booking['category'] }}</span>
                    <x-customer.status-pill :tone="$statusTone" :label="$statusLabel" class="self-start" />
                    <div class="flex flex-col gap-2 text-sm text-body"><span>{{ $booking['when'] }}</span><span>{{ $booking['where'] }}</span></div>
                    <a href="{{ route('customer.bookings.show', $booking['reference']) }}" class="btn-brand-outline min-h-11 text-sm">{{ $statusTone === 'amber' ? 'Review quote' : 'View booking' }}</a>
                </section>
                <p class="rounded-2xl bg-brand-tint p-4 text-[13px] leading-[1.55] text-brand-deep">Keep payments in Grab A Hand. Never pay a pro directly in cash or by bank transfer.</p>
            </aside>
        </div>
    </div>
</x-customer.layout>
