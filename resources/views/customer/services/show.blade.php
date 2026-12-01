<x-customer.layout :title="$category['name']" active="services" :customer="$customer" footer>
    <section class="border-b border-line bg-white">
        <div class="wrap flex flex-col gap-6 py-10">
            <nav aria-label="Breadcrumb" class="flex flex-wrap gap-2 text-sm text-muted">
                <a href="{{ route('customer.home') }}" class="text-body hover:text-ink">Home</a><span aria-hidden="true">/</span>
                <a href="{{ route('customer.services.index') }}" class="text-body hover:text-ink">Services</a><span aria-hidden="true">/</span>
                <span aria-current="page" class="font-semibold text-ink">{{ $category['name'] }}</span>
            </nav>
            <div class="flex flex-wrap items-center gap-7">
                <span class="grid size-[84px] flex-none place-items-center rounded-[22px] bg-brand text-white"><x-customer.icon :name="$category['icon']" :size="42" class="[stroke-width:1.6]" /></span>
                <div class="flex flex-[1_1_420px] flex-col gap-2">
                    <h1 class="text-[clamp(32px,4vw,44px)] font-extrabold tracking-[-0.03em]">{{ $category['name'] }}</h1>
                    <p class="max-w-[640px] text-[17px] leading-relaxed text-body">{{ $category['description'] }}</p>
                </div>
                <div class="flex flex-none flex-col gap-1 rounded-2xl border border-line bg-canvas px-[22px] py-[18px]">
                    <span class="text-[13px] font-semibold text-muted">Booking deposit</span>
                    <span class="text-[28px] font-extrabold tracking-[-0.02em]">{{ $category['deposit'] }}</span>
                    <span class="text-[13px] text-body">Credited to your final bill</span>
                </div>
            </div>
        </div>
    </section>

    <section class="wrap flex flex-wrap items-start gap-8 pb-24 pt-10">
        <div class="flex min-w-0 flex-[999_1_560px] flex-col gap-5">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-2xl font-extrabold tracking-[-0.02em]">Choose a service</h2>
                <span class="text-sm text-muted">{{ count($services) }} services</span>
            </div>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,300px),1fr))] gap-4">
                @foreach ($services as $service)
                    <div class="lift flex flex-col gap-3.5 rounded-[18px] border border-line bg-white p-[22px]">
                        <div class="flex flex-col gap-1.5">
                            <h3 class="text-[17px] font-bold">{{ $service['name'] }}</h3>
                            <p class="text-sm leading-[1.55] text-body">{{ $service['description'] }}</p>
                        </div>
                        <div class="mt-auto flex items-center justify-between gap-3 border-t border-hairline pt-3.5">
                            <span class="text-[13px] text-body">Deposit <strong class="text-ink">{{ $service['deposit'] }}</strong></span>
                            <a href="{{ route('customer.booking.create', $service['slug']) }}" class="btn-cta min-h-11 px-[18px] text-sm" aria-label="Book {{ $service['name'] }}">Book<x-customer.icon name="arrow-right" :size="16" /></a>
                        </div>
                    </div>
                @endforeach
            </div>

            @if (count($pros))
                <h2 class="mt-7 text-2xl font-extrabold tracking-[-0.02em]">{{ $category['name'] }} pros near you</h2>
                <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,260px),1fr))] gap-4">
                    @foreach ($pros as $pro)
                        <div class="flex flex-col gap-3.5 rounded-[18px] border border-line bg-white p-5">
                            <div class="flex items-center gap-3">
                                <x-customer.avatar :initials="$pro['initials']" :tone="$pro['tone']" />
                                <div class="flex flex-col gap-0.5"><span class="font-bold">{{ $pro['name'] }}</span><span class="text-[13px] text-body">{{ $pro['company'] }}</span></div>
                            </div>
                            <div class="flex gap-4 text-[13px] text-body">
                                <span class="inline-flex items-center gap-1"><x-customer.icon name="star" :size="15" class="text-accent" /><strong class="text-ink">{{ $pro['rating'] }}</strong> ({{ $pro['reviews'] }})</span>
                                <span>{{ $pro['jobs'] }} jobs</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <aside class="flex min-w-0 flex-[1_1_300px] flex-col gap-4">
            <div class="card flex flex-col gap-4 p-6">
                <h2 class="text-lg font-bold">How pricing works</h2>
                @foreach ([
                    ['Deposit now.', $category['deposit_short'].' confirms your booking and is credited later.'],
                    ['Approve the quote.', 'Your pro inspects and sends an itemised quote.'],
                    ['Pay the balance.', 'After the job, minus the deposit.'],
                ] as $i => [$lead, $text])
                    <div class="flex gap-3">
                        <span class="grid size-7 flex-none place-items-center rounded-lg bg-brand-tint text-[13px] font-extrabold text-brand-dark">{{ $i + 1 }}</span>
                        <p class="text-sm leading-[1.55] text-body"><strong class="text-ink">{{ $lead }}</strong> {{ $text }}</p>
                    </div>
                @endforeach
            </div>
            <div class="card flex flex-col gap-3 p-6">
                <h2 class="text-lg font-bold">Not sure which to pick?</h2>
                <p class="text-sm leading-[1.55] text-body">Choose <strong class="text-ink">{{ $category['fallback_service']['name'] }}</strong> and describe the problem. Your pro will diagnose it on site.</p>
                <a href="{{ route('customer.booking.create', $category['fallback_service']['slug']) }}" class="btn-brand-outline min-h-[46px]">Book {{ Str::lower($category['fallback_service']['name']) }}</a>
            </div>
        </aside>
    </section>
</x-customer.layout>
