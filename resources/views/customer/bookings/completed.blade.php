@php
    $pro = $booking['pro'];
    $money = fn (float $n): string => '$'.number_format($n, 2);
@endphp
<x-customer.layout :title="$booking['title'].' · #'.$booking['reference']" active="bookings" :customer="$customer">
    <div class="wrap flex flex-col gap-6 pb-24 pt-8">
        <a href="{{ route('customer.bookings.index', ['tab' => 'completed']) }}" class="inline-flex min-h-9 items-center gap-1.5 self-start text-sm font-semibold text-body hover:text-ink"><x-customer.icon name="arrow-left" :size="16" />My bookings</a>

        <div class="flex flex-wrap items-start justify-between gap-5">
            <div class="flex flex-col gap-2">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-[clamp(28px,3vw,36px)] font-extrabold tracking-[-0.03em]">{{ $booking['title'] }}</h1>
                    @if ($booking['is_paid'])
                        <x-customer.status-pill tone="green" label="Paid" size="md" />
                    @else
                        <x-customer.status-pill tone="orange" label="Balance due" size="md" />
                    @endif
                </div>
                <span class="text-sm text-muted">{{ $booking['category'] }} · #{{ $booking['reference'] }} · Completed {{ $booking['completed_at'] }}</span>
            </div>
            <a href="{{ route('customer.bookings.invoice', $booking['reference']) }}" class="btn-outline min-h-[46px] px-[18px] text-sm"><x-customer.icon name="receipt" :size="18" />View invoice</a>
        </div>

        <div class="flex flex-wrap items-start gap-6">
            <div class="flex min-w-0 flex-[999_1_560px] flex-col gap-5">
                @if ($booking['is_paid'])
                    <section role="status" class="flex flex-wrap items-center gap-[18px] rounded-[20px] border border-green-200 bg-white p-7">
                        <span class="grid size-14 place-items-center rounded-full bg-green-100 text-green-700"><x-customer.icon name="check" :size="28" class="[stroke-width:2.6]" /></span>
                        <div class="flex flex-[1_1_260px] flex-col gap-1"><span class="text-[19px] font-extrabold">Payment of {{ $booking['paid_total'] }} received</span><span class="text-sm text-body">A receipt has been emailed to you. Thanks for booking with Grab A Hand.</span></div>
                        <a href="{{ route('customer.bookings.invoice', $booking['reference']) }}" class="btn-outline min-h-[46px] px-[18px]">Download invoice</a>
                    </section>
                @else
                    {{-- The tip is the only customer-chosen amount; the balance is recomputed server-side. --}}
                    <form method="POST" action="{{ route('customer.bookings.balance', $booking['reference']) }}"
                          x-data="{ balance: {{ $booking['balance'] }}, tip: {{ (int) old('tip', $booking['default_tip']) }}, custom: false, get total() { return '$' + (this.balance + (Number(this.tip) || 0)).toFixed(2) } }"
                          class="flex flex-col gap-5 rounded-[20px] border-[1.5px] border-accent bg-white p-7 shadow-[0_12px_32px_rgba(15,23,42,.06)]">
                        @csrf
                        <div class="flex flex-col gap-1">
                            <h2 class="text-xl font-extrabold">Pay the remaining balance</h2>
                            <span class="text-sm text-body">{{ $pro['first_name'] }} marked the job complete. Check the charges and pay to close the booking.</span>
                        </div>
                        <div class="flex flex-col gap-3 text-[15px]">
                            @foreach ($booking['charges'] as $charge)
                                <div class="flex justify-between gap-3">
                                    <span>{{ $charge['label'] }}@if ($charge['badge'])<span class="ml-1.5 inline-block rounded-md bg-green-100 px-2 py-0.5 text-xs font-bold text-green-800">{{ $charge['badge'] }}</span>@endif</span>
                                    <span>{{ $charge['amount'] }}</span>
                                </div>
                            @endforeach
                            <div class="flex justify-between font-semibold text-green-700"><span>{{ $booking['deposit']['label'] }}</span><span>{{ $booking['deposit']['amount'] }}</span></div>
                            <div class="h-px bg-line"></div>
                            <div class="flex justify-between font-bold"><span>Balance</span><span>{{ $money($booking['balance']) }}</span></div>
                        </div>

                        <fieldset class="flex flex-col gap-2.5">
                            <legend class="mb-2.5 text-[15px] font-bold">Add a tip for {{ $pro['first_name'] }} <span class="font-medium text-muted">(100% goes to your pro)</span></legend>
                            <div class="grid grid-cols-[repeat(auto-fit,minmax(90px,1fr))] gap-2.5">
                                @foreach ($booking['tip_options'] as $amount)
                                    <label class="press grid min-h-[50px] place-items-center rounded-xl border-[1.5px] border-line bg-white text-[15px] font-bold has-checked:border-brand has-checked:bg-brand-tint has-checked:text-brand-dark has-focus-visible:outline-2 has-focus-visible:outline-brand">
                                        <input type="radio" name="tip_choice" value="{{ $amount }}" class="sr-only" x-on:change="custom = false; tip = {{ $amount }}" @checked(! old('tip_custom') && (int) old('tip', $booking['default_tip']) === $amount)>
                                        {{ $amount === 0 ? 'No tip' : '$'.$amount }}
                                    </label>
                                @endforeach
                                <label class="press grid min-h-[50px] place-items-center rounded-xl border-[1.5px] border-line bg-white text-[15px] font-bold has-checked:border-brand has-checked:bg-brand-tint has-checked:text-brand-dark has-focus-visible:outline-2 has-focus-visible:outline-brand">
                                    <input type="radio" name="tip_choice" value="custom" class="sr-only" x-on:change="custom = true; $nextTick(() => $refs.customTip.focus())">Custom
                                </label>
                            </div>
                            <label x-show="custom" x-cloak class="flex max-w-[220px] items-center gap-2 rounded-xl border border-line-strong px-3.5 focus-within:outline-2 focus-within:outline-brand">
                                <span class="font-bold text-muted">$</span>
                                <input x-ref="customTip" type="number" min="0" max="500" step="1" x-model.number="tip" aria-label="Custom tip amount" class="min-h-12 w-full text-[15px] font-semibold outline-none">
                            </label>
                            <input type="hidden" name="tip" x-bind:value="Number(tip) || 0">
                            @error('tip')<span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>@enderror
                        </fieldset>

                        <div class="flex items-baseline justify-between rounded-[14px] bg-canvas px-5 py-[18px]"><span class="font-bold">Total to pay</span><span class="text-[30px] font-extrabold tracking-[-0.02em]" x-text="total">{{ $money($booking['balance'] + $booking['default_tip']) }}</span></div>
                        <div class="flex items-center gap-3 text-sm text-body"><x-customer.icon name="card" />{{ $booking['card'] }}<a href="#" class="link ml-auto font-bold">Change</a></div>
                        <button type="submit" class="btn-cta min-h-14 rounded-[14px] text-[17px]">Pay <span x-text="total">{{ $money($booking['balance'] + $booking['default_tip']) }}</span></button>
                    </form>
                @endif

                <form method="POST" action="{{ route('customer.bookings.review', $booking['reference']) }}" class="card flex flex-col gap-[18px] p-7"
                      x-data="{ rating: {{ (int) old('rating', 5) }}, words: ['', 'Poor', 'Fair', 'Good', 'Very good', 'Excellent'] }">
                    @csrf
                    <div class="flex flex-col gap-1"><h2 class="text-xl font-extrabold">Rate your experience</h2><span class="text-sm text-body">Your review helps other customers and rewards great pros.</span></div>
                    <fieldset class="flex flex-wrap items-center gap-1">
                        <legend class="sr-only">Rating</legend>
                        @foreach (range(1, 5) as $star)
                            <label class="press grid size-11 place-items-center rounded-lg sm:size-12 has-focus-visible:outline-2 has-focus-visible:outline-brand">
                                <input type="radio" name="rating" value="{{ $star }}" x-model.number="rating" class="sr-only" @checked((int) old('rating', 5) === $star)>
                                <span class="sr-only">{{ $star }} {{ Str::plural('star', $star) }}</span>
                                <svg viewBox="0 0 24 24" width="36" height="36" aria-hidden="true" class="stroke-[1.5] [stroke-linejoin:round]" x-bind:class="rating >= {{ $star }} ? 'fill-accent stroke-accent' : 'fill-transparent stroke-subtle'"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z"/></svg>
                            </label>
                        @endforeach
                        <span class="ml-2 font-bold text-slate-700" x-text="words[rating]" aria-live="polite"></span>
                    </fieldset>
                    <fieldset>
                        <legend class="sr-only">What went well?</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($booking['review_tags'] as $tag)
                                <label class="press inline-flex min-h-10 items-center rounded-full border border-line-strong bg-white px-3.5 text-sm font-semibold text-slate-700 has-checked:border-brand has-checked:bg-brand has-checked:text-white has-focus-visible:outline-2 has-focus-visible:outline-brand">
                                    <input type="checkbox" name="tags[]" value="{{ $tag }}" class="sr-only" @checked(in_array($tag, old('tags', ['On time', 'Professional'])))>{{ $tag }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <x-customer.field label="Write a review" name="comment" type="textarea" rows="3" :optional="true" placeholder="What went well? Anything {{ $pro['first_name'] }} could do better?" />
                    <button type="submit" class="press min-h-12 self-start rounded-xl bg-brand px-[22px] font-bold text-white hover:bg-brand-dark">Submit review</button>
                </form>
            </div>

            <aside class="flex min-w-0 flex-[1_1_300px] flex-col gap-4">
                <section class="card flex flex-col gap-3.5 p-[22px]">
                    <div class="flex items-center gap-3"><x-customer.avatar :initials="$pro['initials']" :size="50" /><div class="flex flex-col"><span class="font-bold">{{ $pro['name'] }}</span><span class="text-[13px] text-body">{{ $pro['company'] }}</span></div></div>
                    <a href="{{ route('customer.bookings.chat', $booking['reference']) }}" class="btn-outline min-h-11 text-sm"><x-customer.icon name="chat" :size="18" />Message</a>
                </section>
                <section class="card flex flex-col gap-3 p-[22px]">
                    <h2 class="text-base font-bold">Job timeline</h2>
                    <ol class="flex flex-col gap-3 text-sm">
                        @foreach ($booking['timeline'] as [$label, $time, $strong])
                            <li class="flex justify-between gap-2"><span @class(['font-bold' => $strong])>{{ $label }}</span><span class="shrink-0 whitespace-nowrap text-muted">{{ $time }}</span></li>
                        @endforeach
                    </ol>
                </section>
                <section class="flex items-start gap-3 rounded-2xl bg-brand-tint p-[18px]">
                    <x-customer.icon name="help" class="text-brand-dark" />
                    <span class="text-sm leading-[1.55] text-brand-deep">Something not right? <a href="{{ route('customer.support.index', ['booking' => $booking['reference']]) }}" class="font-bold underline">Open a support ticket</a> before paying.</span>
                </section>
            </aside>
        </div>
    </div>
</x-customer.layout>
