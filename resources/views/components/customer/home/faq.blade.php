{{-- FAQ: native <details> so it works without JavaScript. --}}
<section id="faq" class="scroll-mt-24 bg-mist py-20">
    <div class="wrap grid gap-10 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
        <div class="flex flex-col items-start gap-4">
            <span class="text-xs font-bold uppercase tracking-[.14em] text-cta">Helpful answers</span>
            <h2 class="text-[clamp(30px,3.6vw,44px)] font-extrabold leading-[1.1] tracking-[-0.03em]">Good questions. <span class="text-cta">Clear answers.</span></h2>
            <p class="text-base text-body">Know what to expect before you get started.</p>
            <a href="{{ route('customer.services.index') }}" class="btn-cta mt-2 min-h-12 px-6">Get started<x-customer.icon name="arrow-right" :size="18" /></a>
        </div>
        <div class="flex flex-col gap-3">
            @foreach ([
                ["Do I need to know exactly what's wrong?", "Not at all. Choose the closest service and describe what you're seeing. You can add details and photos when making the request."],
                ['When do I approve the final price?', 'After your pro inspects the job, they send an itemised quote. Work starts only after you approve it, and any extra work needs your OK.'],
                ['How does the booking deposit work?', "You pay a small deposit when you book to confirm the request. It's credited against your final bill, and you pay the balance once the job is done."],
                ['Can I follow the status of my service?', 'Yes. Every booking has its own page with the status, your technician, the quote and payments, and you get notified as it moves along.'],
            ] as $i => [$question, $answer])
                <details @if ($i === 0) open @endif class="group rounded-2xl border border-line bg-white">
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 font-bold [&::-webkit-details-marker]:hidden">
                        {{ $question }}
                        <x-customer.icon name="chevron-right" :size="18" class="rotate-90 text-muted transition-transform group-open:-rotate-90" />
                    </summary>
                    <p class="px-5 pb-5 text-sm leading-relaxed text-body">{{ $answer }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
