@php [$statusLabel, $statusTone] = $ticket['status']; @endphp
<x-customer.layout :title="'Ticket #'.$ticket['reference']" active="support" :customer="$customer">
    <div class="wrap flex flex-col gap-[18px] pb-16 pt-7">
        <a href="{{ route('customer.support.index') }}" class="inline-flex min-h-9 items-center gap-1.5 self-start text-sm font-semibold text-body hover:text-ink"><x-customer.icon name="arrow-left" :size="16" />All tickets</a>

        <div class="flex flex-wrap items-start gap-5">
            <section class="flex min-w-0 flex-[999_1_600px] flex-col overflow-hidden rounded-[22px] border border-line bg-white">
                <header class="flex flex-col gap-1.5 border-b border-line px-6 py-5">
                    <h1 class="text-[22px] font-extrabold tracking-[-0.02em]">{{ $ticket['subject'] }}</h1>
                    <span class="text-sm text-muted">#{{ $ticket['reference'] }} · {{ $ticket['opened'] }}</span>
                </header>
                <div role="log" class="flex flex-col gap-5 bg-canvas p-6">
                    @foreach ($ticket['entries'] as $entry)
                        @if ($entry['type'] === 'event')
                            <div class="flex items-center gap-3 rounded-[14px] border border-dashed border-line-strong bg-white px-4 py-3 text-sm text-body"><x-customer.icon name="receipt" :size="18" class="text-brand" />{{ $entry['text'] }}</div>
                        @elseif ($entry['type'] === 'mine')
                            <div class="flex flex-row-reverse items-start gap-3">
                                <x-customer.avatar :initials="$customer['initials']" tone="blue" :size="38" />
                                <div class="flex max-w-[72%] flex-col items-end gap-1"><div class="rounded-[18px_18px_4px_18px] bg-brand px-4 py-3.5 text-[15px] leading-[1.55] text-white">{{ $entry['text'] }}</div><span class="text-xs text-muted">{{ $entry['meta'] }}</span></div>
                            </div>
                        @else
                            <div class="flex items-start gap-3">
                                <span class="grid size-[38px] flex-none place-items-center rounded-full bg-ink text-white"><x-customer.icon name="logo" :size="18" class="[stroke-width:2.2]" /></span>
                                <div class="flex max-w-[72%] flex-col gap-1"><div class="rounded-[18px_18px_18px_4px] border border-line bg-white px-4 py-3.5 text-[15px] leading-[1.55]">{{ $entry['text'] }}</div><span class="text-xs text-muted">{{ $entry['meta'] }}</span></div>
                            </div>
                        @endif
                    @endforeach
                </div>
                @unless ($ticket['is_closed'])
                    <form method="POST" action="{{ route('customer.support.reply', $ticket['reference']) }}" enctype="multipart/form-data" class="flex flex-col gap-3 border-t border-line px-6 py-[18px]">
                        @csrf
                        <x-customer.field label="Reply" name="message" type="textarea" rows="3" placeholder="Write your reply" required />
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <label class="link inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm font-bold has-focus-visible:outline-2 has-focus-visible:outline-brand"><x-customer.icon name="paperclip" :size="18" />Attach<input type="file" name="attachments[]" accept="image/*" multiple class="sr-only"></label>
                            <button type="submit" class="btn-cta min-h-12 px-6">Send reply</button>
                        </div>
                    </form>
                @endunless
            </section>

            <aside class="flex min-w-0 flex-[1_1_280px] flex-col gap-3.5">
                <section class="card flex flex-col gap-3.5 p-5">
                    <span class="eyebrow">Ticket details</span>
                    <dl class="grid grid-cols-[auto_1fr] gap-x-3.5 gap-y-2.5 text-sm">
                        <dt class="text-muted">Status</dt><dd class="text-right"><x-customer.status-pill :tone="$statusTone" :label="$statusLabel" /></dd>
                        <dt class="text-muted">Topic</dt><dd class="text-right font-semibold">{{ $ticket['topic'] }}</dd>
                        @if ($ticket['booking'])
                            <dt class="text-muted">Booking</dt><dd class="text-right"><a href="{{ route('customer.bookings.show', $ticket['booking']) }}" class="link font-bold">#{{ $ticket['booking'] }}</a></dd>
                        @endif
                        <dt class="text-muted">Opened</dt><dd class="text-right font-semibold">{{ $ticket['opened_short'] }}</dd>
                    </dl>
                </section>
                @unless ($ticket['is_closed'])
                    <section class="card flex flex-col gap-2.5 p-5">
                        <span class="font-bold">Issue resolved?</span>
                        <span class="text-sm leading-[1.55] text-body">Close the ticket. You can reopen it within 7 days.</span>
                        <form method="POST" action="{{ route('customer.support.close', $ticket['reference']) }}">
                            @csrf
                            <button type="submit" class="btn-outline min-h-11 w-full text-sm">Close ticket</button>
                        </form>
                    </section>
                @endunless
            </aside>
        </div>
    </div>
</x-customer.layout>
