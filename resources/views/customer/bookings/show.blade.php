@php
    $quote = $booking['quote'];
    [$statusLabel, $statusTone] = $booking['status'];
    $pro = $booking['pro'];
@endphp
<x-customer.layout :title="$booking['title'].' · #'.$booking['reference']" active="bookings" :customer="$customer">
    <div class="wrap flex flex-col gap-6 pb-24 pt-8">
        <a href="{{ route('customer.bookings.index') }}" class="inline-flex min-h-9 items-center gap-1.5 self-start text-sm font-semibold text-body hover:text-ink"><x-customer.icon name="arrow-left" :size="16" />My bookings</a>

        <div class="flex flex-wrap items-start justify-between gap-5">
            <div class="flex flex-col gap-2">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-[clamp(28px,3vw,36px)] font-extrabold tracking-[-0.03em]">{{ $booking['title'] }}</h1>
                    <x-customer.status-pill :tone="$statusTone" :label="$statusLabel" size="md" />
                </div>
                <span class="text-sm text-muted">{{ $booking['category'] }} · #{{ $booking['reference'] }} · Booked {{ $booking['booked_on'] }}</span>
            </div>
            <div class="flex flex-wrap gap-2.5">
                @if ($pro)
                    <a href="{{ route('customer.bookings.chat', $booking['reference']) }}" class="btn-outline min-h-[46px] px-[18px] text-sm"><x-customer.icon name="chat" :size="18" />Message pro</a>
                @endif
                <a href="{{ route('customer.support.index', ['booking' => $booking['reference']]) }}" class="btn-outline min-h-[46px] px-[18px] text-sm"><x-customer.icon name="help" :size="18" />Get help</a>
            </div>
        </div>

        <section aria-label="Progress" class="card overflow-x-auto px-7 py-6">
            <ol class="grid min-w-[680px] grid-cols-6 gap-2">
                @foreach ($booking['steps'] as $step)
                    <li class="flex flex-col gap-2.5" @if ($step['state'] === 'current') aria-current="step" @endif>
                        <div class="flex items-center gap-2">
                            <span @class([
                                'grid size-[30px] flex-none place-items-center rounded-full border-2 text-[13px] font-extrabold',
                                'border-green-700 bg-green-700 text-white' => $step['state'] === 'done',
                                'border-brand bg-brand text-white' => $step['state'] === 'current',
                                'border-line-strong bg-white text-muted' => $step['state'] === 'upcoming',
                            ])>
                                @if ($step['state'] === 'done')<x-customer.icon name="check" :size="14" class="[stroke-width:3]" />@else{{ $step['number'] }}@endif
                            </span>
                            <span @class(['h-[3px] flex-1 rounded-sm', 'bg-green-700' => $step['state'] === 'done', 'bg-line' => $step['state'] !== 'done'])></span>
                        </div>
                        <span @class(['text-sm font-bold', 'text-muted' => $step['state'] === 'upcoming'])>{{ $step['label'] }}</span>
                        <span class="text-xs text-muted">{{ $step['time'] }}</span>
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="flex flex-wrap items-start gap-6">
            <div class="flex min-w-0 flex-[999_1_560px] flex-col gap-5">
                @if ($pro)
                    <section class="card flex flex-wrap items-center gap-[18px] p-6">
                        <x-customer.avatar :initials="$pro['initials']" :size="60" />
                        <div class="flex flex-[1_1_220px] flex-col gap-1">
                            <span class="eyebrow">Your pro</span>
                            <span class="text-lg font-bold">{{ $pro['name'] }} · {{ $pro['company'] }}</span>
                            <span class="inline-flex flex-wrap items-center gap-1.5 text-sm text-body"><x-customer.icon name="star" :size="15" class="text-accent" /><strong class="text-ink">{{ $pro['rating'] }}</strong> ({{ $pro['reviews'] }} reviews) · {{ $pro['presence'] }}</span>
                        </div>
                        <div class="flex gap-2.5">
                            <a href="tel:{{ $pro['phone'] }}" aria-label="Call {{ $pro['name'] }}" class="btn-outline size-[46px]"><x-customer.icon name="phone" /></a>
                            <a href="{{ route('customer.bookings.chat', $booking['reference']) }}" aria-label="Message {{ $pro['name'] }}" class="btn-outline size-[46px]"><x-customer.icon name="chat" /></a>
                        </div>
                    </section>
                @endif

                @if ($quote)
                    <section @class(['flex flex-col gap-5 rounded-[20px] bg-white p-7 shadow-[0_12px_32px_rgba(15,23,42,.06)]', 'border-[1.5px] border-accent' => $quote['status'] === 'pending', 'border border-line' => $quote['status'] !== 'pending'])>
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex flex-col gap-1">
                                <h2 class="text-xl font-extrabold">Inspection quote</h2>
                                <span class="text-sm text-body">{{ $quote['sent'] }}</span>
                            </div>
                            <a href="{{ $quote['pdf_url'] }}" class="link inline-flex min-h-11 items-center gap-1.5 text-sm font-bold"><x-customer.icon name="download" :size="16" />Quote PDF</a>
                        </div>
                        @if ($quote['note'])
                            <p class="rounded-xl bg-canvas px-4 py-3.5 text-sm leading-relaxed text-slate-700">“{{ $quote['note'] }}”</p>
                        @endif
                        <table class="w-full border-collapse text-[15px]">
                            <thead><tr>
                                <th scope="col" class="eyebrow border-b border-line pb-2.5 text-left">Item</th>
                                <th scope="col" class="eyebrow border-b border-line pb-2.5 text-right">Amount</th>
                            </tr></thead>
                            <tbody>
                                @foreach ($quote['items'] as [$label, $amount])
                                    <tr><td class="border-b border-hairline py-3">{{ $label }}</td><td class="border-b border-hairline py-3 text-right">{{ $amount }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="flex flex-col gap-2 text-[15px]">
                            <div class="flex justify-between text-lg font-extrabold"><span>Quote total</span><span>{{ $quote['total'] }}</span></div>
                            <div class="flex justify-between font-semibold text-green-700"><span>Deposit already paid</span><span>−{{ $quote['deposit'] }}</span></div>
                            <div class="flex justify-between text-body"><span>Balance after the job</span><span class="font-bold text-ink">{{ $quote['balance'] }}</span></div>
                        </div>

                        @if ($quote['status'] === 'pending')
                            <div class="flex flex-wrap gap-3 pt-1">
                                <form method="POST" action="{{ route('customer.bookings.quote.reject', $booking['reference']) }}" class="flex flex-[1_1_180px]"
                                      x-data x-on:submit="if (! confirm('Reject this quote? We\'ll let your pro know and our team will contact you.')) $event.preventDefault()">
                                    @csrf
                                    <button type="submit" class="btn-outline min-h-[52px] w-full rounded-[14px] text-[15px] !text-red-700">Reject quote</button>
                                </form>
                                <form method="POST" action="{{ route('customer.bookings.quote.approve', $booking['reference']) }}" class="flex flex-[2_1_240px]">
                                    @csrf
                                    <button type="submit" class="btn-cta min-h-[52px] w-full rounded-[14px] text-base">Approve quote · {{ $quote['total'] }}</button>
                                </form>
                            </div>
                            <p class="text-[13px] text-muted">Nothing is charged now. You'll pay the balance once the work is complete.</p>
                        @elseif ($quote['status'] === 'approved')
                            <div role="status" class="flex items-center gap-3 rounded-[14px] bg-green-100 p-4 font-semibold text-green-800"><x-customer.icon name="check" :size="22" class="[stroke-width:2.4]" />Quote approved. {{ Str::before($pro['name'], ' ') }} has started the work.</div>
                        @else
                            <div role="status" class="flex items-center gap-3 rounded-[14px] bg-red-100 p-4 font-semibold text-red-800"><x-customer.icon name="x" :size="22" />Quote rejected. We've let {{ Str::before($pro['name'], ' ') }} know. Our team will contact you about next steps.</div>
                        @endif
                    </section>
                @endif

                <section class="card flex flex-col gap-3.5 p-6">
                    <h2 class="text-lg font-bold">Your request</h2>
                    <p class="text-[15px] leading-relaxed text-slate-700">{{ $booking['description'] }}</p>
                    @if (count($booking['photos']))
                        <div class="flex flex-wrap gap-2.5">
                            @foreach ($booking['photos'] as $i => $photo)
                                @if ($photo['url'])
                                    <a href="{{ $photo['url'] }}" target="_blank" rel="noopener"><img src="{{ $photo['url'] }}" alt="Photo {{ $i + 1 }}" class="size-24 rounded-xl object-cover"></a>
                                @else
                                    <span role="img" aria-label="Photo {{ $i + 1 }}" class="size-24 rounded-xl {{ $photo['tone'] }}"></span>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            <aside class="flex min-w-0 flex-[1_1_300px] flex-col gap-4">
                <section class="card flex flex-col gap-4 p-[22px]">
                    <h2 class="text-base font-bold">Schedule &amp; location</h2>
                    <div class="flex gap-3 text-sm"><x-customer.icon name="calendar" :size="18" class="text-muted" /><span><strong>{{ $booking['schedule']['date'] }}</strong><br><span class="text-body">{{ $booking['schedule']['window'] }}</span></span></div>
                    <div class="flex gap-3 text-sm"><x-customer.icon name="pin" :size="18" class="text-muted" /><span><strong>{{ $booking['address']['label'] }}</strong><br><span class="text-body">{{ $booking['address']['line'] }}</span></span></div>
                </section>
                <section class="card flex flex-col gap-3 p-[22px]">
                    <h2 class="text-base font-bold">Payments</h2>
                    <div class="flex items-center justify-between text-sm"><span>Booking deposit</span><span class="inline-flex items-center gap-1.5 font-bold text-green-800"><x-customer.icon name="check" :size="15" class="[stroke-width:2.6]" />{{ $booking['payments']['deposit'] }} paid</span></div>
                    <div class="flex justify-between text-sm"><span>Balance</span><span class="text-body">Due after the job</span></div>
                    <span class="text-[13px] text-muted">{{ $booking['payments']['card'] }} · {{ $booking['payments']['paid_on'] }}</span>
                </section>
                @if ($booking['cancel_note'])
                    <section class="card flex flex-col gap-2.5 p-[22px]">
                        <h2 class="text-base font-bold">Need to cancel?</h2>
                        <p class="text-sm leading-[1.55] text-body">{{ $booking['cancel_note'] }}</p>
                        <form method="POST" action="{{ route('customer.bookings.cancel', $booking['reference']) }}" x-data x-on:submit="if (! confirm('Cancel this booking?')) $event.preventDefault()">
                            @csrf
                            <button type="submit" class="min-h-11 cursor-pointer text-sm font-bold text-red-700 hover:underline">Cancel booking</button>
                        </form>
                    </section>
                @endif
            </aside>
        </div>
    </div>
</x-customer.layout>
