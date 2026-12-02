<x-customer.layout title="Request sent" active="bookings" :customer="$customer">
    <div class="mx-auto max-w-[720px] px-[clamp(16px,4vw,32px)] pb-24 pt-16">
        <section class="flex flex-col items-center gap-6 rounded-[28px] border border-line bg-white p-[clamp(24px,5vw,48px)] text-center shadow-[0_20px_48px_rgba(15,23,42,.06)]">
            <span class="grid size-[84px] place-items-center rounded-full bg-green-100 text-green-700 shadow-[0_0_0_10px_#F0FDF4]"><x-customer.icon name="check" :size="40" class="[stroke-width:2.6]" /></span>
            <div class="flex flex-col gap-2.5">
                @if ($booking['pro'])
                    <h1 class="text-[clamp(28px,3.5vw,36px)] font-extrabold tracking-[-0.03em]">Request sent to {{ $booking['pro'] }}.</h1>
                    <p class="text-base leading-relaxed text-body">Your {{ $booking['deposit'] }} deposit is confirmed. We'll notify you as soon as {{ $booking['pro'] }} accepts your {{ Str::lower($booking['service']) }} request.</p>
                @else
                    <h1 class="text-[clamp(28px,3.5vw,36px)] font-extrabold tracking-[-0.03em]">Request sent. We're finding your pro.</h1>
                    <p class="text-base leading-relaxed text-body">Your {{ $booking['deposit'] }} deposit is confirmed. We've sent your {{ Str::lower($booking['service']) }} request to the pros near you and will notify you as soon as one accepts.</p>
                @endif
            </div>
            <div class="flex flex-wrap justify-center gap-2.5">
                <span class="rounded-full bg-hairline px-3.5 py-2 text-sm font-semibold">Booking #{{ $booking['reference'] }}</span>
                <x-customer.status-pill tone="blue" :label="$booking['pro'] ? 'Waiting for the pro' : 'Finding a pro'" size="md" />
            </div>
            <ol class="mt-2 flex w-full flex-col gap-[18px] rounded-[18px] bg-canvas p-6 text-left">
                @foreach ([
                    ['Request & deposit', 'Done. '.$booking['service'].', '.$booking['when'].'.', 'done'],
                    [$booking['pro'] ? $booking['pro'].' accepts' : 'A pro accepts', "You'll see who's coming.", 'current'],
                    ['Inspection & quote', 'Approve the itemised quote before work starts.', 'upcoming'],
                    ['Job done, pay the balance', 'Your deposit is deducted automatically.', 'upcoming'],
                ] as $i => [$heading, $text, $state])
                    <li class="flex gap-3.5">
                        <span @class([
                            'grid size-7 flex-none place-items-center rounded-full text-[13px] font-extrabold',
                            'bg-green-700 text-white' => $state === 'done',
                            'bg-brand text-white' => $state === 'current',
                            'border-2 border-line-strong text-muted' => $state === 'upcoming',
                        ])>
                            @if ($state === 'done')<x-customer.icon name="check" :size="14" class="[stroke-width:3]" />@else{{ $i + 1 }}@endif
                        </span>
                        <div class="flex flex-col gap-0.5"><span class="font-bold">{{ $heading }}</span><span class="text-sm text-body">{{ $text }}</span></div>
                    </li>
                @endforeach
            </ol>
            <div class="flex w-full flex-wrap justify-center gap-3">
                <a href="{{ route('customer.bookings.show', $booking['reference']) }}" class="btn-cta min-h-[52px] flex-[1_1_200px] rounded-[14px]">View booking</a>
                <a href="{{ route('customer.home') }}" class="btn-outline min-h-[52px] flex-[1_1_200px] rounded-[14px]">Back to home</a>
            </div>
        </section>
    </div>
</x-customer.layout>
