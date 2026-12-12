{{--
    Booking deposit or balance payment. Amounts always come from BookingPaymentService, never the page.
    gateway "stripe": Stripe Payment Element (cards, wallets); gateway "fake": local/testing, already paid.
    $payment: kind (deposit|balance), heading, subheading, amount, confirm_url, return_url, retry_url, lines.
--}}
@php
    $gateway = $intent['gateway'] ?? null;
    $isDeposit = $payment['kind'] === 'deposit';
    $payLabel = 'Pay '.$payment['amount'].($isDeposit ? ' deposit' : '');
@endphp
<x-customer.layout :title="$isDeposit ? 'Pay deposit' : 'Pay balance'" :active="$isDeposit ? 'services' : 'bookings'" :customer="$customer">
    @if ($gateway === 'stripe')
        <x-slot:head>
            <script src="https://js.stripe.com/v3/"></script>
        </x-slot:head>
    @endif

    <div class="mx-auto flex max-w-[1080px] flex-col gap-7 px-[clamp(16px,4vw,32px)] pb-24 pt-9">
        @if ($isDeposit)
            <ol aria-label="Booking progress" class="flex flex-wrap items-center gap-3 text-sm font-semibold">
                <li class="flex items-center gap-2 text-green-700"><span class="grid size-[26px] place-items-center rounded-full bg-green-100"><x-customer.icon name="check" :size="14" class="[stroke-width:3]" /></span>Job details</li>
                <li aria-hidden="true" class="h-0.5 w-10 bg-line-strong"></li>
                <li aria-current="step" class="flex items-center gap-2 text-brand-dark"><span class="grid size-[26px] place-items-center rounded-full bg-brand text-xs text-white">2</span>Deposit</li>
                <li aria-hidden="true" class="h-0.5 w-10 bg-line-strong"></li>
                <li class="flex items-center gap-2 text-muted"><span class="grid size-[26px] place-items-center rounded-full border-2 border-line-strong text-xs">3</span>Find a pro</li>
            </ol>
        @else
            <a href="{{ route('customer.bookings.show', $booking['reference']) }}" class="inline-flex min-h-9 items-center gap-1.5 self-start text-sm font-semibold text-body hover:text-ink"><x-customer.icon name="arrow-left" :size="16" />Back to booking</a>
        @endif

        <div class="flex flex-wrap items-start gap-7">
            <section class="flex min-w-0 flex-[999_1_520px] flex-col gap-[22px] rounded-[22px] border border-line bg-white p-[clamp(20px,3vw,36px)]">
                <div class="flex flex-col gap-1.5">
                    <h1 class="text-[28px] font-extrabold tracking-[-0.025em]">{{ $payment['heading'] }}</h1>
                    <p class="text-[15px] text-body">{{ $payment['subheading'] }}</p>
                </div>

                @foreach (array_filter([$paymentError, $errors->first('payment')]) as $message)
                    <p role="alert" class="rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm font-semibold text-red-800">{{ $message }}</p>
                @endforeach

                @if ($gateway === 'stripe')
                    <div x-data="stripeCheckout(@js([
                        'publishableKey' => $intent['publishable_key'],
                        'clientSecret' => $intent['client_secret'],
                        'returnUrl' => $payment['return_url'],
                    ]))" class="flex flex-col gap-[22px]">
                        <div x-ref="element" class="min-h-[220px]">
                            <div x-show="!ready && !error" class="grid min-h-[220px] place-items-center text-sm text-muted">Loading secure payment form…</div>
                        </div>
                        <p x-show="error" x-text="error" x-cloak role="alert" class="rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm font-semibold text-red-800"></p>
                        <button type="button" x-on:click="pay()" x-bind:disabled="!ready || paying" class="btn-cta min-h-14 rounded-[14px] text-[17px] disabled:opacity-60">
                            <x-customer.icon name="lock" :size="18" /><span x-text="paying ? 'Processing…' : @js($payLabel)">{{ $payLabel }}</span>
                        </button>
                        <form x-ref="confirmForm" method="POST" action="{{ $payment['confirm_url'] }}" class="hidden">
                            @csrf
                            <input x-ref="intentId" type="hidden" name="payment_intent_id">
                        </form>
                    </div>
                    <p class="flex items-center justify-center gap-1.5 text-[13px] text-muted"><x-customer.icon name="shield" :size="15" />Payments are processed securely by Stripe. We never see your card number.</p>
                @elseif ($gateway)
                    {{-- Fake gateway (local/testing): the payment has already "succeeded"; confirming applies it. --}}
                    <form method="POST" action="{{ $payment['confirm_url'] }}" class="flex flex-col gap-4">
                        @csrf
                        <input type="hidden" name="payment_intent_id" value="{{ $intent['payment_intent_id'] }}">
                        <p class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-sm leading-normal text-amber-900">
                            <x-customer.icon name="help" :size="18" class="mt-px flex-none" />
                            Test payments are on, so no card is needed and nothing is charged.
                        </p>
                        <button type="submit" class="btn-cta min-h-14 rounded-[14px] text-[17px]"><x-customer.icon name="lock" :size="18" />{{ $payLabel }} (test)</button>
                    </form>
                @else
                    <a href="{{ $payment['retry_url'] }}" class="btn-outline min-h-12 self-start px-5">Try again</a>
                @endif
            </section>

            <aside class="flex min-w-0 flex-[1_1_300px] flex-col gap-[18px] rounded-[22px] border border-line bg-white p-6">
                <h2 class="text-lg font-bold">{{ $isDeposit ? 'Order summary' : 'Booking' }}</h2>
                <div class="flex items-center gap-3.5">
                    <span class="grid size-[46px] flex-none place-items-center rounded-xl bg-brand-tint text-brand"><x-customer.icon :name="$booking['icon']" :size="22" /></span>
                    <div class="flex min-w-0 flex-col"><span class="font-bold">{{ $booking['service'] }}</span><span class="text-[13px] text-body">{{ $booking['category'] }}</span></div>
                </div>
                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2.5 text-sm">
                    <dt class="text-muted">Booking</dt><dd class="text-right font-semibold">#{{ $booking['reference'] }}</dd>
                    <dt class="text-muted">When</dt><dd class="text-right font-semibold">{{ $booking['when'] }}</dd>
                    <dt class="text-muted">Where</dt><dd class="text-right font-semibold">{{ $booking['where'] }}</dd>
                    @if ($booking['urgency'])
                        <dt class="text-muted">Urgency</dt><dd class="text-right font-semibold">{{ $booking['urgency'] }}</dd>
                    @endif
                    <dt class="text-muted">Pro</dt><dd class="text-right font-semibold">{{ $booking['pro'] ?? 'Any available pro nearby' }}</dd>
                </dl>
                <div class="h-px bg-line"></div>
                @foreach ($payment['lines'] as [$label, $value])
                    <div class="flex justify-between text-sm"><span class="text-body">{{ $label }}</span><span class="font-semibold">{{ $value }}</span></div>
                @endforeach
                <div class="flex items-baseline justify-between border-t border-dashed border-line-strong pt-3.5"><span class="font-bold">Due today</span><span class="text-[26px] font-extrabold">{{ $payment['amount'] }}</span></div>
                @if ($isDeposit)
                    <p class="rounded-xl bg-canvas p-3.5 text-[13px] leading-[1.55] text-body">You can cancel any time before work starts. For questions about your deposit, contact support from your booking.</p>
                @endif
            </aside>
        </div>
    </div>
</x-customer.layout>
