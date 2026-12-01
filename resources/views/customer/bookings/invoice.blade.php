<x-customer.layout :title="'Invoice '.$invoice['number']" active="bookings" :customer="$customer">
    <div class="mx-auto flex max-w-[880px] flex-col gap-5 px-[clamp(16px,4vw,32px)] pb-24 pt-8 print:p-0">
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a href="{{ route('customer.bookings.show', $booking['reference']) }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-body hover:text-ink"><x-customer.icon name="arrow-left" :size="16" />Back to booking</a>
            <div class="flex gap-2.5">
                <button type="button" onclick="window.print()" class="btn-outline min-h-[46px] px-[18px] text-sm">Print</button>
                <a href="{{ $invoice['pdf_url'] }}" class="btn-cta min-h-[46px] px-[18px] text-sm"><x-customer.icon name="download" :size="18" />Download PDF</a>
            </div>
        </div>

        <article class="flex flex-col gap-9 rounded-[22px] border border-line bg-white p-[clamp(24px,5vw,52px)] shadow-[0_20px_48px_rgba(15,23,42,.05)] print:border-0 print:shadow-none">
            <header class="flex flex-wrap items-start justify-between gap-6">
                <div class="flex items-center gap-2.5"><span class="grid size-[42px] place-items-center rounded-xl bg-brand text-white"><x-customer.icon name="logo" :size="24" class="[stroke-width:2.2]" /></span><span class="text-xl font-extrabold">Grab A Hand</span></div>
                <div class="flex flex-col items-end gap-1.5 text-right">
                    <h1 class="text-[28px] font-extrabold tracking-[-0.02em]">Invoice</h1>
                    <span class="text-sm text-body">{{ $invoice['number'] }}</span>
                    @if ($invoice['is_paid'])
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-[5px] text-[13px] font-bold text-green-800"><x-customer.icon name="check" :size="14" class="[stroke-width:2.8]" />Paid</span>
                    @else
                        <x-customer.status-pill tone="orange" label="Balance due" size="md" />
                    @endif
                </div>
            </header>

            <div class="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-6 text-sm leading-relaxed">
                <div class="flex flex-col gap-1"><span class="eyebrow tracking-[.06em]">Billed to</span><span class="font-bold">{{ $invoice['billed_to']['name'] }}</span><span class="text-body">{!! collect($invoice['billed_to']['lines'])->map(fn ($l) => e($l))->implode('<br>') !!}</span></div>
                <div class="flex flex-col gap-1"><span class="eyebrow tracking-[.06em]">Service provider</span><span class="font-bold">{{ $invoice['provider'] }}</span><span class="text-body">Technician: {{ $invoice['technician'] }}</span></div>
                <div class="flex flex-col gap-1"><span class="eyebrow tracking-[.06em]">Details</span><span class="text-body">Booking <strong class="text-ink">#{{ $booking['reference'] }}</strong><br>Service date {{ $invoice['service_date'] }}<br>Issued {{ $invoice['issued'] }}</span></div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[480px] border-collapse text-[15px]">
                    <thead><tr class="bg-canvas">
                        <th scope="col" class="rounded-l-[10px] px-3.5 py-3 text-left text-xs font-bold tracking-[.05em] text-body">DESCRIPTION</th>
                        <th scope="col" class="px-3.5 py-3 text-right text-xs font-bold tracking-[.05em] text-body">QTY</th>
                        <th scope="col" class="rounded-r-[10px] px-3.5 py-3 text-right text-xs font-bold tracking-[.05em] text-body">AMOUNT</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($invoice['lines'] as [$description, $note, $quantity, $amount])
                            <tr>
                                <td class="border-b border-hairline p-3.5">{{ $description }}@if ($note) <span class="text-[13px] text-muted">· {{ $note }}</span>@endif</td>
                                <td class="border-b border-hairline p-3.5 text-right">{{ $quantity }}</td>
                                <td class="border-b border-hairline p-3.5 text-right">{{ $amount }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-start justify-between gap-7">
                <div class="flex flex-[1_1_260px] flex-col gap-2.5 text-sm">
                    <span class="eyebrow tracking-[.06em]">Payments</span>
                    @foreach ($invoice['payments'] as [$label, $date, $amount])
                        <div class="flex justify-between gap-3"><span>{{ $label }}<br><span class="text-muted">{{ $date }}</span></span><span class="font-semibold">{{ $amount }}</span></div>
                    @endforeach
                </div>
                <div class="flex w-full flex-[0_1_300px] flex-col gap-2.5 text-[15px]">
                    <div class="flex justify-between"><span class="text-body">Subtotal</span><span>{{ $invoice['subtotal'] }}</span></div>
                    <div class="flex justify-between"><span class="text-body">Tip</span><span>{{ $invoice['tip'] }}</span></div>
                    <div class="flex justify-between border-t-2 border-ink pt-2.5 text-xl font-extrabold"><span>Total</span><span>{{ $invoice['total'] }}</span></div>
                    <div class="flex justify-between font-semibold text-green-700"><span>Paid</span><span>{{ $invoice['paid'] }}</span></div>
                    <div class="flex justify-between rounded-[10px] bg-canvas px-3 py-2.5 font-bold"><span>Balance due</span><span>{{ $invoice['due'] }}</span></div>
                </div>
            </div>

            <footer class="border-t border-line pt-6 text-[13px] leading-relaxed text-muted">Questions about this invoice? Open a ticket from your booking or visit Help &amp; support. Payments processed by Stripe.</footer>
        </article>
    </div>
</x-customer.layout>
