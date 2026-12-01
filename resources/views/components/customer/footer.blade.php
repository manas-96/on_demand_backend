<footer class="bg-ink text-line-strong">
    <div class="wrap flex flex-col gap-12 pb-8 pt-16">
        <div class="flex flex-wrap gap-12">
            <div class="flex max-w-[360px] flex-[1_1_280px] flex-col gap-4">
                <a href="{{ route('customer.home') }}" class="flex items-center gap-2.5 text-white">
                    <span class="grid size-9 place-items-center rounded-[10px] bg-brand"><x-customer.icon name="logo" class="[stroke-width:2.2]" /></span>
                    <span class="text-lg font-extrabold">Grab A Hand</span>
                </a>
                <p class="text-sm leading-[1.7]">Trusted local professionals for repairs, cleaning and maintenance, booked online in minutes.</p>
            </div>
            @foreach ([
                'Services' => [['Plumbing', route('customer.services.show', 'plumbing')], ['Electrical', route('customer.services.show', 'electrical')], ['Cleaning', route('customer.services.show', 'cleaning')], ['All services', route('customer.services.index')]],
                'Company' => [['About us', '#'], ['Become a provider', route('register.provider')], ['Careers', '#']],
                'Help' => [['Help & support', route('customer.support.index')], ['Terms of service', '#'], ['Privacy policy', route('privacy-policy')]],
            ] as $heading => $links)
                <nav aria-label="{{ $heading }}" class="flex flex-[1_1_150px] flex-col gap-3 text-sm">
                    <span class="mb-1 font-bold text-white">{{ $heading }}</span>
                    @foreach ($links as [$label, $href])
                        <a href="{{ $href }}" class="text-line-strong hover:text-white">{{ $label }}</a>
                    @endforeach
                </nav>
            @endforeach
        </div>
        <div class="flex flex-wrap justify-between gap-4 border-t border-night pt-6 text-[13px] text-subtle">
            <span>© {{ date('Y') }} Grab A Hand. All rights reserved.</span>
            <span>Payments secured by Stripe</span>
        </div>
    </div>
</footer>
