<footer class="bg-ink text-line-strong">
    <div class="wrap flex flex-col gap-12 pb-8 pt-16">
        <div class="flex flex-wrap gap-10">
            <div class="flex max-w-[320px] flex-[1_1_240px] flex-col gap-4">
                <a href="{{ route('customer.home') }}" class="flex items-center gap-2.5 text-white">
                    <span class="grid size-9 place-items-center rounded-[10px] bg-cta"><x-customer.icon name="logo" class="[stroke-width:2.2]" /></span>
                    <span class="text-lg font-extrabold">Grab A Hand</span>
                </a>
                <p class="text-sm leading-[1.7]">Clear home service requests, organised bookings and better communication from start to finish.</p>
            </div>
            @foreach ([
                'Explore' => [['Services', route('customer.services.index')], ['How it works', route('customer.home').'#how-it-works'], ['FAQs', route('customer.home').'#faq']],
                'For professionals' => [['Become a provider', route('register.provider')], ['Partner login', route('login')]],
                'Help' => [['Help & support', route('customer.support.index')], ['Privacy policy', route('privacy-policy')]],
            ] as $heading => $links)
                <nav aria-label="{{ $heading }}" class="flex flex-[1_1_140px] flex-col gap-3 text-sm">
                    <span class="mb-1 font-bold text-white">{{ $heading }}</span>
                    @foreach ($links as [$label, $href])
                        <a href="{{ $href }}" class="text-line-strong hover:text-white">{{ $label }}</a>
                    @endforeach
                </nav>
            @endforeach
            <div class="flex flex-[1_1_200px] flex-col items-start gap-3 text-sm">
                <span class="mb-1 font-bold text-white">Ready to book?</span>
                <p class="leading-relaxed">Pick a service, pay a small deposit and approve the quote before work starts.</p>
                <a href="{{ route('customer.services.index') }}" class="press inline-flex min-h-11 items-center gap-2 rounded-xl border border-cta px-4 font-bold text-white hover:bg-cta">Book a service<x-customer.icon name="arrow-right" :size="16" /></a>
            </div>
        </div>
        <div class="flex flex-wrap justify-between gap-4 border-t border-night pt-6 text-[13px] text-subtle">
            <span>© {{ date('Y') }} Grab A Hand. All rights reserved.</span>
            <span>Payments secured by Stripe</span>
        </div>
    </div>
</footer>
