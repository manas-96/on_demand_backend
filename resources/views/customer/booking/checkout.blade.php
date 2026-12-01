{{--
    Deposit payment. The card block is where the Stripe Payment Element mounts
    (#payment-element); the fields below are the static look until Stripe.js is wired.
    The amount is always computed server-side (BookingPaymentService), never posted.
--}}
<x-customer.layout title="Pay deposit" active="services" :customer="$customer">
    <div class="mx-auto flex max-w-[1080px] flex-col gap-7 px-[clamp(16px,4vw,32px)] pb-24 pt-9">
        <ol aria-label="Booking progress" class="flex flex-wrap items-center gap-3 text-sm font-semibold">
            <li class="flex items-center gap-2 text-green-700"><span class="grid size-[26px] place-items-center rounded-full bg-green-100"><x-customer.icon name="check" :size="14" class="[stroke-width:3]" /></span>Job details</li>
            <li aria-hidden="true" class="h-0.5 w-10 bg-line-strong"></li>
            <li aria-current="step" class="flex items-center gap-2 text-brand-dark"><span class="grid size-[26px] place-items-center rounded-full bg-brand text-xs text-white">2</span>Deposit</li>
            <li aria-hidden="true" class="h-0.5 w-10 bg-line-strong"></li>
            <li class="flex items-center gap-2 text-muted"><span class="grid size-[26px] place-items-center rounded-full border-2 border-line-strong text-xs">3</span>Find a pro</li>
        </ol>

        <div class="flex flex-wrap items-start gap-7">
            <form method="POST" action="{{ route('customer.booking.deposit', $booking['reference']) }}" class="flex min-w-0 flex-[999_1_520px] flex-col gap-[22px] rounded-[22px] border border-line bg-white p-[clamp(20px,3vw,36px)]">
                @csrf
                <div class="flex flex-col gap-1.5">
                    <h1 class="text-[28px] font-extrabold tracking-[-0.025em]">Pay your booking deposit</h1>
                    <p class="text-[15px] text-body">We'll start finding a pro as soon as it's confirmed.</p>
                </div>

                <div id="express-checkout" class="grid grid-cols-[repeat(auto-fit,minmax(180px,1fr))] gap-2.5">
                    <button type="button" class="press min-h-[52px] rounded-xl bg-ink text-[15px] font-bold text-white">Apple Pay</button>
                    <button type="button" class="btn-outline min-h-[52px] text-[15px]">Google Pay</button>
                </div>
                <div class="flex items-center gap-3 text-[13px] text-muted"><span class="h-px flex-1 bg-line"></span>or pay with card<span class="h-px flex-1 bg-line"></span></div>

                <div id="payment-element" class="flex flex-col gap-3.5">
                    <label class="flex flex-col gap-2 text-sm font-semibold">Card number
                        <span class="flex min-h-[52px] items-center gap-2.5 rounded-xl border border-line-strong px-3.5 text-muted focus-within:outline-2 focus-within:outline-brand">
                            <x-customer.icon name="card" />
                            <input type="text" inputmode="numeric" autocomplete="cc-number" placeholder="1234 1234 1234 1234" class="w-full min-w-0 text-[15px] font-medium text-ink outline-none">
                        </span>
                    </label>
                    <div class="grid grid-cols-2 gap-3.5">
                        <label class="flex flex-col gap-2 text-sm font-semibold">Expiry<input type="text" autocomplete="cc-exp" placeholder="MM / YY" class="field min-h-[52px]"></label>
                        <label class="flex flex-col gap-2 text-sm font-semibold">CVC<input type="text" inputmode="numeric" autocomplete="cc-csc" placeholder="CVC" class="field min-h-[52px]"></label>
                    </div>
                    <div class="grid grid-cols-2 gap-3.5">
                        <label class="flex flex-col gap-2 text-sm font-semibold">Country<select autocomplete="country" class="field min-h-[52px]"><option>United States</option></select></label>
                        <label class="flex flex-col gap-2 text-sm font-semibold">ZIP<input type="text" autocomplete="postal-code" class="field min-h-[52px]"></label>
                    </div>
                </div>
                <label class="flex min-h-11 items-center gap-2.5 text-sm text-slate-700"><input type="checkbox" name="save_card" value="1" checked class="size-5 accent-brand">Save this card for the balance payment</label>

                <button type="submit" class="btn-cta min-h-14 rounded-[14px] text-[17px]"><x-customer.icon name="lock" :size="18" />Pay {{ $booking['deposit'] }} deposit</button>
                <p class="flex items-center justify-center gap-1.5 text-[13px] text-muted"><x-customer.icon name="shield" :size="15" />Payments are processed securely by Stripe</p>
            </form>

            <aside class="flex min-w-0 flex-[1_1_300px] flex-col gap-[18px] rounded-[22px] border border-line bg-white p-6">
                <h2 class="text-lg font-bold">Order summary</h2>
                <div class="flex items-center gap-3.5">
                    <span class="grid size-[46px] place-items-center rounded-xl bg-brand-tint text-brand"><x-customer.icon :name="$booking['icon']" :size="22" /></span>
                    <div class="flex flex-col"><span class="font-bold">{{ $booking['service'] }}</span><span class="text-[13px] text-body">{{ $booking['category'] }}</span></div>
                </div>
                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2.5 text-sm">
                    <dt class="text-muted">When</dt><dd class="text-right font-semibold">{{ $booking['when'] }}</dd>
                    <dt class="text-muted">Where</dt><dd class="text-right font-semibold">{{ $booking['where'] }}</dd>
                    <dt class="text-muted">Urgency</dt><dd class="text-right font-semibold">{{ $booking['urgency'] }}</dd>
                </dl>
                <div class="h-px bg-line"></div>
                <div class="flex justify-between text-sm"><span class="text-body">Booking deposit</span><span class="font-semibold">{{ $booking['deposit'] }}</span></div>
                <div class="flex justify-between text-sm"><span class="text-body">Balance</span><span class="font-semibold text-body">After the job</span></div>
                <div class="flex items-baseline justify-between border-t border-dashed border-line-strong pt-3.5"><span class="font-bold">Due today</span><span class="text-[26px] font-extrabold">{{ $booking['deposit'] }}</span></div>
                <p class="rounded-xl bg-canvas p-3.5 text-[13px] leading-[1.55] text-body">Cancel before a pro is assigned for a full refund of your deposit.</p>
            </aside>
        </div>
    </div>
</x-customer.layout>
