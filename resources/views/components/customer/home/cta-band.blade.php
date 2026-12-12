{{-- Closing call to action above the footer. --}}
<section class="bg-white py-16">
    <div class="wrap">
        <div class="relative flex flex-wrap items-center justify-between gap-6 overflow-hidden rounded-[28px] bg-gradient-to-br from-brand-deep to-cta p-[clamp(28px,5vw,48px)] text-white">
            <span aria-hidden="true" class="absolute -right-16 -top-24 size-[280px] rounded-full bg-white/8"></span>
            <div class="relative flex flex-col gap-2">
                <span class="text-xs font-bold uppercase tracking-[.14em] text-white/70">Ready when you are</span>
                <h2 class="text-[clamp(26px,3vw,34px)] font-extrabold tracking-[-0.025em]">Let's make home feel easy again.</h2>
                <p class="text-white/80">Start with the service you need. We'll guide you through the next steps.</p>
            </div>
            <a href="{{ route('customer.services.index') }}" class="press relative inline-flex min-h-12 items-center gap-2 rounded-xl bg-white px-6 font-bold text-ink hover:bg-line">Book a service<x-customer.icon name="arrow-right" :size="18" /></a>
        </div>
    </div>
</section>
