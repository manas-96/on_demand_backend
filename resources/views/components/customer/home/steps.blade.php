{{-- How booking works, in the order the backend runs it: request, deposit, quote approval, completion. --}}
<section id="how-it-works" class="scroll-mt-24 bg-mist py-20">
    <div class="wrap flex flex-col gap-10">
        <x-customer.home.heading eyebrow="No guesswork" title="Booking should feel this simple" text="Four clear steps, with helpful updates along the way." center />
        <ol class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['search', 'Choose your service', 'Tell us what needs fixing, cleaning or improving, and pick a time that suits you.'],
                ['card', 'Pay a small deposit', 'A booking deposit confirms your request and is credited against your final bill.'],
                ['receipt', 'Approve the quote', 'Your pro inspects the job and sends an itemised quote. Work starts only after you approve.'],
                ['check', 'Track it to done', 'Follow progress, then pay the remaining balance and rate your pro.'],
            ] as $i => [$icon, $heading, $text])
                <li class="relative flex flex-col gap-4 rounded-[20px] border border-line bg-white p-6">
                    <span aria-hidden="true" class="absolute right-5 top-4 text-[28px] font-extrabold text-line">{{ sprintf('%02d', $i + 1) }}</span>
                    <span class="grid size-11 place-items-center rounded-xl bg-brand-tint text-cta"><x-customer.icon :name="$icon" :size="20" /></span>
                    <span class="sr-only">Step {{ $i + 1 }}:</span>
                    <h3 class="text-[17px] font-bold">{{ $heading }}</h3>
                    <p class="text-sm leading-relaxed text-body">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
