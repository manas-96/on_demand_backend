@php
    $quote = $booking['quote'];
    $pro = $booking['pro'];
    $tech = $booking['technician'];
    $pay = $booking['payments'];
    $schedule = $booking['schedule'];
    $alert = 'rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800';
@endphp
<x-customer.layout :title="$booking['title'].' · #'.$booking['reference']" active="bookings" :customer="$customer">
    <div class="wrap flex flex-col gap-6 pb-24 pt-8">
        <a href="{{ route('customer.bookings.index') }}" class="inline-flex min-h-9 items-center gap-1.5 self-start text-sm font-semibold text-body hover:text-ink"><x-customer.icon name="arrow-left" :size="16" />My bookings</a>

        <div class="flex flex-wrap items-start justify-between gap-5">
            <div class="flex flex-col gap-2">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-[clamp(28px,3vw,36px)] font-extrabold tracking-[-0.03em]">{{ $booking['title'] }}</h1>
                    <x-customer.status-pill :tone="$booking['tone']" :label="$booking['status']" size="md" />
                </div>
                <span class="text-sm text-muted">{{ $booking['category'] }} · #{{ $booking['reference'] }} · Booked {{ $booking['booked_on'] }}</span>
            </div>
            <div class="flex flex-wrap gap-2.5">
                @if ($pay['has_invoice'])
                    <a href="{{ route('customer.bookings.invoice', $booking['reference']) }}" target="_blank" rel="noopener" class="btn-outline min-h-[46px] px-[18px] text-sm"><x-customer.icon name="receipt" :size="18" />Invoice</a>
                @endif
                <a href="{{ route('customer.support.index', ['booking' => $booking['reference']]) }}" class="btn-outline min-h-[46px] px-[18px] text-sm"><x-customer.icon name="help" :size="18" />Get help</a>
            </div>
        </div>

        @foreach (['booking', 'quote', 'payment'] as $key)
            @error($key)<p role="alert" class="{{ $alert }}">{{ $message }}</p>@enderror
        @endforeach

        {{-- The one thing to do next, as in the app's booking details --}}
        @if ($booking['is_cancelled'])
            <section role="status" class="flex items-start gap-3.5 rounded-[20px] border border-red-200 bg-white p-6">
                <span class="grid size-11 flex-none place-items-center rounded-full bg-red-100 text-red-700"><x-customer.icon name="x" :size="22" /></span>
                <div class="flex flex-col gap-1"><span class="font-bold">This booking was cancelled.</span><span class="text-sm text-body">Questions about your deposit? <a href="{{ route('customer.support.index', ['booking' => $booking['reference']]) }}" class="link font-semibold">Contact support</a>.</span></div>
            </section>
        @elseif ($booking['stage'] === 0)
            <section class="flex flex-wrap items-center gap-5 rounded-[20px] border-[1.5px] border-accent bg-white p-6">
                <div class="flex flex-[1_1_280px] flex-col gap-1"><span class="text-lg font-extrabold">Pay your {{ $pay['deposit'] }} deposit to send this request</span><span class="text-sm text-body">Pros only see your request once the deposit is paid.</span></div>
                <a href="{{ route('customer.booking.checkout', $booking['reference']) }}" class="btn-cta min-h-12 px-6">Pay deposit<x-customer.icon name="arrow-right" :size="18" /></a>
            </section>
        @elseif ($pay['is_paid'])
            <section role="status" class="flex flex-wrap items-center gap-[18px] rounded-[20px] border border-green-200 bg-white p-6">
                <span class="grid size-14 place-items-center rounded-full bg-green-100 text-green-700"><x-customer.icon name="check" :size="28" class="[stroke-width:2.6]" /></span>
                <div class="flex flex-[1_1_260px] flex-col gap-1"><span class="text-[19px] font-extrabold">Paid in full{{ $pay['invoice_total'] ? ' · '.$pay['invoice_total'] : '' }}</span><span class="text-sm text-body">Thanks for booking with Grab A Hand.</span></div>
                @if ($pay['has_invoice'])
                    <a href="{{ route('customer.bookings.invoice', $booking['reference']) }}" target="_blank" rel="noopener" class="btn-outline min-h-[46px] px-[18px]"><x-customer.icon name="download" :size="18" />Invoice</a>
                @endif
            </section>
        @elseif ($pay['can_pay_balance'])
            {{-- The tip is the only amount the customer chooses; the balance is recomputed on the server. --}}
            <form id="pay" method="GET" action="{{ route('customer.bookings.balance', $booking['reference']) }}"
                  x-data="{ balance: {{ $pay['balance_due'] }}, tip: 0, custom: false, get total() { return '$' + (this.balance + (Number(this.tip) || 0)).toFixed(2) } }"
                  class="flex flex-col gap-5 rounded-[20px] border-[1.5px] border-accent bg-white p-7 shadow-[0_12px_32px_rgba(15,23,42,.06)]">
                <div class="flex flex-col gap-1">
                    <h2 class="text-xl font-extrabold">Pay the remaining balance</h2>
                    <span class="text-sm text-body">The job is done. Check the charges and pay to close the booking.</span>
                </div>
                <div class="flex flex-col gap-2.5 text-[15px]">
                    @if ($pay['invoice_total'])
                        <div class="flex justify-between"><span>Invoice total</span><span>{{ $pay['invoice_total'] }}</span></div>
                    @endif
                    <div class="flex justify-between font-semibold text-green-700"><span>Deposit already paid</span><span>−{{ $pay['deposit'] }}</span></div>
                    <div class="h-px bg-line"></div>
                    <div class="flex justify-between font-bold"><span>Balance</span><span>{{ $pay['balance_label'] }}</span></div>
                </div>
                <fieldset class="flex flex-col gap-2.5">
                    <legend class="mb-2.5 text-[15px] font-bold">Add a tip <span class="font-medium text-muted">(100% goes to your pro)</span></legend>
                    <div class="grid grid-cols-[repeat(auto-fit,minmax(90px,1fr))] gap-2.5">
                        @foreach ($booking['tip_options'] as $amount)
                            <label class="press grid min-h-[50px] cursor-pointer place-items-center rounded-xl border-[1.5px] border-line bg-white text-[15px] font-bold has-checked:border-brand has-checked:bg-brand-tint has-checked:text-brand-dark has-focus-visible:outline-2 has-focus-visible:outline-brand">
                                <input type="radio" name="tip_choice" value="{{ $amount }}" class="sr-only" x-on:change="custom = false; tip = {{ $amount }}" @checked($amount === 0)>
                                {{ $amount === 0 ? 'No tip' : '$'.$amount }}
                            </label>
                        @endforeach
                        <label class="press grid min-h-[50px] cursor-pointer place-items-center rounded-xl border-[1.5px] border-line bg-white text-[15px] font-bold has-checked:border-brand has-checked:bg-brand-tint has-checked:text-brand-dark has-focus-visible:outline-2 has-focus-visible:outline-brand">
                            <input type="radio" name="tip_choice" value="custom" class="sr-only" x-on:change="custom = true; $nextTick(() => $refs.customTip.focus())">Custom
                        </label>
                    </div>
                    <label x-show="custom" x-cloak class="flex max-w-[220px] items-center gap-2 rounded-xl border border-line-strong px-3.5 focus-within:outline-2 focus-within:outline-brand">
                        <span class="font-bold text-muted">$</span>
                        <input x-ref="customTip" type="number" min="0" max="500" step="1" x-model.number="tip" aria-label="Custom tip amount" class="min-h-12 w-full text-[15px] font-semibold outline-none">
                    </label>
                    <input type="hidden" name="tip" x-bind:value="Number(tip) || 0" value="0">
                    @error('tip')<span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>@enderror
                </fieldset>
                <div class="flex items-baseline justify-between rounded-[14px] bg-canvas px-5 py-[18px]"><span class="font-bold">Total to pay</span><span class="text-[30px] font-extrabold tracking-[-0.02em]" x-text="total">{{ $pay['balance_label'] }}</span></div>
                <button type="submit" class="btn-cta min-h-14 rounded-[14px] text-[17px]">Continue to payment<x-customer.icon name="arrow-right" :size="18" /></button>
            </form>
        @endif

        @unless ($booking['is_cancelled'])
            <section aria-label="Progress" class="card overflow-x-auto px-7 py-6">
                <ol class="grid min-w-[720px] grid-cols-6 gap-2">
                    @foreach ($booking['steps'] as $i => $step)
                        <li class="flex flex-col gap-2.5" @if ($step['state'] === 'current') aria-current="step" @endif>
                            <div class="flex items-center gap-2">
                                <span @class([
                                    'grid size-[30px] flex-none place-items-center rounded-full border-2 text-[13px] font-extrabold',
                                    'border-green-700 bg-green-700 text-white' => $step['state'] === 'done',
                                    'border-brand bg-brand text-white' => $step['state'] === 'current',
                                    'border-line-strong bg-white text-muted' => $step['state'] === 'upcoming',
                                ])>
                                    @if ($step['state'] === 'done')<x-customer.icon name="check" :size="14" class="[stroke-width:3]" />@else{{ $i + 1 }}@endif
                                </span>
                                @unless ($loop->last)
                                    <span @class(['h-[3px] flex-1 rounded-sm', 'bg-green-700' => $step['state'] === 'done', 'bg-line' => $step['state'] !== 'done'])></span>
                                @endunless
                            </div>
                            <span @class(['text-sm font-bold', 'text-muted' => $step['state'] === 'upcoming'])>{{ $step['label'] }}</span>
                            @if ($step['time'])<span class="text-xs text-muted">{{ $step['time'] }}</span>@endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @endunless

        <div class="flex flex-wrap items-start gap-6">
            <div class="flex min-w-0 flex-[999_1_560px] flex-col gap-5">
                @if ($pro)
                    <section class="card flex flex-col gap-4 p-6">
                        <div class="flex flex-wrap items-center gap-[18px]">
                            <x-customer.avatar :initials="$pro['initials']" :size="56" />
                            <div class="flex min-w-0 flex-[1_1_220px] flex-col gap-1">
                                <span class="eyebrow">Your pro</span>
                                <span class="text-lg font-bold">{{ $pro['name'] }}</span>
                                <span class="inline-flex flex-wrap items-center gap-1.5 text-sm text-body">
                                    @if ($pro['rating'])
                                        <x-customer.icon name="star" :size="15" class="text-accent" /><strong class="text-ink">{{ $pro['rating'] }}</strong> ({{ $pro['reviews'] }} {{ Str::plural('review', $pro['reviews']) }})
                                    @else
                                        New on Grab A Hand
                                    @endif
                                    @if ($pro['owner'] && $pro['owner'] !== $pro['name']) · {{ $pro['owner'] }} @endif
                                </span>
                            </div>
                            @if ($pro['phone'])
                                <a href="tel:{{ $pro['phone'] }}" class="btn-outline min-h-[46px] px-4 text-sm"><x-customer.icon name="phone" :size="18" />Call</a>
                            @endif
                        </div>
                        @if ($tech)
                            <div class="flex flex-wrap items-center gap-3.5 border-t border-hairline pt-4">
                                <x-customer.avatar :initials="$tech['initials']" tone="blue" :size="44" />
                                <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                                    <span class="text-[13px] font-semibold text-muted">Technician</span>
                                    <span class="font-bold">{{ $tech['name'] }}@if ($tech['status'])<span class="ml-2 text-sm font-semibold text-brand-dark">{{ $tech['status'] }}</span>@endif</span>
                                </div>
                                @if ($tech['phone'])
                                    <a href="tel:{{ $tech['phone'] }}" class="btn-outline min-h-[46px] px-4 text-sm"><x-customer.icon name="phone" :size="18" />Call</a>
                                @endif
                            </div>
                        @endif
                    </section>
                @endif

                @if ($quote)
                    <section id="quote" @class(['flex flex-col gap-5 rounded-[20px] bg-white p-7 shadow-[0_12px_32px_rgba(15,23,42,.06)]', 'border-[1.5px] border-accent' => $quote['awaiting_approval'], 'border border-line' => ! $quote['awaiting_approval']])>
                        <div class="flex flex-col gap-1">
                            <h2 class="text-xl font-extrabold">Inspection quote</h2>
                            <span class="text-sm text-body">{{ $quote['awaiting_approval'] ? 'Your pro inspected the job. Approve the quote so they can start.' : 'You approved this quote.' }}</span>
                        </div>
                        @if ($quote['notes'])
                            <p class="rounded-xl bg-canvas px-4 py-3.5 text-sm leading-relaxed text-slate-700">“{{ $quote['notes'] }}”</p>
                        @endif
                        @if ($quote['items'])
                            <table class="w-full border-collapse text-[15px]">
                                <thead><tr>
                                    <th scope="col" class="eyebrow border-b border-line pb-2.5 text-left">Item</th>
                                    <th scope="col" class="eyebrow border-b border-line pb-2.5 text-right">Amount</th>
                                </tr></thead>
                                <tbody>
                                    @foreach ($quote['items'] as $item)
                                        <tr>
                                            <td class="border-b border-hairline py-3">{{ $item['description'] }}<span class="ml-2 text-[13px] text-muted">{{ $item['type'] }}@if ($item['quantity'] != 1) · ×{{ rtrim(rtrim(number_format($item['quantity'], 2), '0'), '.') }}@endif</span></td>
                                            <td class="border-b border-hairline py-3 text-right">{{ $item['amount'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                        <div class="flex flex-col gap-2 text-[15px]">
                            @foreach (['Labour' => $quote['labor'], 'Materials' => $quote['materials'], 'Tax' => $quote['tax']] as $label => $amount)
                                @if ($amount)<div class="flex justify-between text-body"><span>{{ $label }}</span><span>{{ $amount }}</span></div>@endif
                            @endforeach
                            @if ($quote['discount'])<div class="flex justify-between text-green-700"><span>Discount</span><span>−{{ $quote['discount'] }}</span></div>@endif
                            <div class="flex justify-between text-lg font-extrabold"><span>Quote total</span><span>{{ $quote['total'] }}</span></div>
                            <div class="flex justify-between font-semibold text-green-700"><span>Deposit already paid</span><span>−{{ $quote['deposit'] }}</span></div>
                            <div class="flex justify-between text-body"><span>Balance after the job</span><span class="font-bold text-ink">{{ $quote['balance'] }}</span></div>
                        </div>

                        @if ($quote['awaiting_approval'])
                            <form method="POST" action="{{ route('customer.bookings.quote.approve', $booking['reference']) }}" class="flex flex-col gap-2.5"
                                  x-data x-on:submit="if (! confirm('Approve this quote of {{ $quote['total'] }}? Your pro will start the work.')) $event.preventDefault()">
                                @csrf
                                <button type="submit" class="btn-cta min-h-[52px] w-full rounded-[14px] text-base">Approve quote · {{ $quote['total'] }}</button>
                                <p class="text-[13px] text-muted">Nothing is charged now. You'll pay the balance once the work is complete. Not happy with the quote? <a href="{{ route('customer.support.index', ['booking' => $booking['reference']]) }}" class="link font-semibold">Talk to support</a> before approving.</p>
                            </form>
                        @endif
                    </section>
                @endif

                <section class="card flex flex-col gap-3.5 p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-lg font-bold">Your request</h2>
                        <span class="text-[13px] font-semibold text-muted">{{ $booking['sent_to'] }}</span>
                    </div>
                    <p class="whitespace-pre-line text-[15px] leading-relaxed text-slate-700">{{ $booking['description'] }}</p>
                    @if ($booking['photos'])
                        <div class="flex flex-wrap gap-2.5">
                            @foreach ($booking['photos'] as $i => $url)
                                <a href="{{ $url }}" target="_blank" rel="noopener"><img src="{{ $url }}" alt="Photo {{ $i + 1 }}" loading="lazy" class="size-24 rounded-xl object-cover"></a>
                            @endforeach
                        </div>
                    @endif
                </section>

                @if ($booking['can_review'])
                    @php $review = $booking['review']; @endphp
                    <form method="POST" action="{{ route('customer.bookings.review', $booking['reference']) }}" class="card flex flex-col gap-[18px] p-7"
                          x-data="{ rating: {{ (int) old('rating', $review['rating'] ?? 5) }}, words: ['', 'Poor', 'Fair', 'Good', 'Very good', 'Excellent'] }">
                        @csrf
                        <div class="flex flex-col gap-1">
                            <h2 class="text-xl font-extrabold">{{ $review ? 'Your review' : 'Rate your experience' }}</h2>
                            <span class="text-sm text-body">{{ $review ? 'You can update your review any time.' : 'Your review helps other customers and rewards great pros.' }}</span>
                        </div>
                        <fieldset class="flex flex-wrap items-center gap-1">
                            <legend class="sr-only">Rating</legend>
                            @foreach (range(1, 5) as $star)
                                <label class="press grid size-11 cursor-pointer place-items-center rounded-lg sm:size-12 has-focus-visible:outline-2 has-focus-visible:outline-brand">
                                    <input type="radio" name="rating" value="{{ $star }}" x-model.number="rating" class="sr-only" @checked((int) old('rating', $review['rating'] ?? 5) === $star)>
                                    <span class="sr-only">{{ $star }} {{ Str::plural('star', $star) }}</span>
                                    <svg viewBox="0 0 24 24" width="36" height="36" aria-hidden="true" class="stroke-[1.5] [stroke-linejoin:round]" x-bind:class="rating >= {{ $star }} ? 'fill-accent stroke-accent' : 'fill-transparent stroke-subtle'"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z"/></svg>
                                </label>
                            @endforeach
                            <span class="ml-2 font-bold text-slate-700" x-text="words[rating]" aria-live="polite"></span>
                        </fieldset>
                        @error('rating')<span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>@enderror
                        <x-customer.field label="Write a review" name="comment" type="textarea" rows="3" :optional="true" maxlength="1000" :value="$review['comment'] ?? null" placeholder="What went well? Anything your pro could do better?" />
                        <button type="submit" class="press min-h-12 self-start rounded-xl bg-brand px-[22px] font-bold text-white hover:bg-brand-dark">{{ $review ? 'Update review' : 'Submit review' }}</button>
                    </form>
                @endif
            </div>

            <aside class="flex min-w-0 flex-[1_1_300px] flex-col gap-4">
                <section class="card flex flex-col gap-4 p-[22px]" x-data="{ editing: {{ $errors->has('reschedule') || $errors->has('preferred_date') || $errors->has('time_window') ? 'true' : 'false' }} }">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold">Schedule &amp; location</h2>
                        @if ($schedule['can_reschedule'])
                            <button type="button" x-on:click="editing = !editing" class="link min-h-9 cursor-pointer text-sm font-bold" x-text="editing ? 'Close' : 'Change'">Change</button>
                        @endif
                    </div>
                    <div class="flex gap-3 text-sm"><x-customer.icon name="calendar" :size="18" class="flex-none text-muted" /><span><strong>{{ $schedule['date'] }}</strong><br><span class="text-body">{{ $schedule['window'] }}</span></span></div>
                    <div class="flex gap-3 text-sm"><x-customer.icon name="pin" :size="18" class="flex-none text-muted" /><span class="text-body">{{ $booking['address'] }}</span></div>
                    @if ($booking['booked_for'])
                        <div class="flex gap-3 text-sm"><x-customer.icon name="user" :size="18" class="flex-none text-muted" /><span class="text-body">Booked for {{ $booking['booked_for'] }}</span></div>
                    @endif
                    <div class="flex gap-3 text-sm"><x-customer.icon name="clipboard" :size="18" class="flex-none text-muted" /><span class="text-body">Urgency: {{ $booking['urgency'] }}</span></div>
                    @if ($schedule['can_reschedule'] && $schedule['reschedule_until'])
                        <span class="text-[13px] text-muted">You can change the time until {{ $schedule['reschedule_until'] }}.</span>
                    @endif

                    @if ($schedule['can_reschedule'])
                        <form method="POST" action="{{ route('customer.bookings.reschedule', $booking['reference']) }}" x-show="editing" x-cloak class="flex flex-col gap-3 border-t border-hairline pt-4">
                            @csrf
                            <label class="flex flex-col gap-1.5 text-sm font-semibold">New date
                                <select name="preferred_date" class="field min-h-11">
                                    @foreach ($days as $day)
                                        <option value="{{ $day['value'] }}" @selected(old('preferred_date', $schedule['current_date']) === $day['value'])>{{ $day['label'] }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold">Arrival window
                                <select name="time_window" class="field min-h-11">
                                    @foreach ($windows as $window)
                                        <option value="{{ $window['value'] }}" @selected(old('time_window', $schedule['current_window']) === $window['value'])>{{ $window['label'] }} · {{ $window['range'] }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @foreach (['reschedule', 'preferred_date', 'time_window'] as $field)
                                @error($field)<span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>@enderror
                            @endforeach
                            <button type="submit" class="btn-brand-outline min-h-11 text-sm">Save new time</button>
                        </form>
                    @endif
                </section>

                <section class="card flex flex-col gap-3 p-[22px]">
                    <h2 class="text-base font-bold">Payments</h2>
                    <div class="flex items-center justify-between gap-2 text-sm">
                        <span>Booking deposit</span>
                        @if ($pay['deposit_paid'])
                            <span class="inline-flex items-center gap-1.5 font-bold text-green-800"><x-customer.icon name="check" :size="15" class="[stroke-width:2.6]" />{{ $pay['deposit'] }} paid</span>
                        @else
                            <span class="font-bold text-orange-800">{{ $pay['deposit'] }} due</span>
                        @endif
                    </div>
                    @if ($pay['invoice_total'])
                        <div class="flex justify-between text-sm"><span>Invoice total</span><span class="font-semibold">{{ $pay['invoice_total'] }}</span></div>
                    @endif
                    <div class="flex justify-between text-sm">
                        <span>Balance</span>
                        <span @class(['font-semibold', 'text-green-800' => $pay['is_paid'], 'text-body' => ! $pay['is_paid']])>
                            {{ $pay['is_paid'] ? 'Paid' : ($pay['can_pay_balance'] ? $pay['balance_label'].' due' : 'Due after the job') }}
                        </span>
                    </div>
                    @if ($pay['deposit_paid_on'])
                        <span class="text-[13px] text-muted">Deposit paid {{ $pay['deposit_paid_on'] }}</span>
                    @endif
                </section>

                @if ($booking['can_cancel'])
                    <section class="card flex flex-col gap-2.5 p-[22px]">
                        <h2 class="text-base font-bold">Need to cancel?</h2>
                        <p class="text-sm leading-[1.55] text-body">You can cancel until the work starts. For questions about your deposit, contact support.</p>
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
