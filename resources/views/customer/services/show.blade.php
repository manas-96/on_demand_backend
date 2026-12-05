<x-customer.layout :title="$category['name']" active="services" :customer="$customer" footer>
    <section class="border-b border-line bg-white">
        <div class="wrap flex flex-col gap-6 py-10">
            <nav aria-label="Breadcrumb" class="flex flex-wrap gap-2 text-sm text-muted">
                <a href="{{ route('customer.home') }}" class="text-body hover:text-ink">Home</a><span aria-hidden="true">/</span>
                <a href="{{ route('customer.services.index') }}" class="text-body hover:text-ink">Services</a><span aria-hidden="true">/</span>
                <span aria-current="page" class="font-semibold text-ink">{{ $category['name'] }}</span>
            </nav>
            <div class="flex flex-wrap items-center gap-7">
                @if ($category['image'])
                    <img src="{{ $category['image'] }}" alt="" class="size-[84px] flex-none rounded-[22px] object-cover">
                @else
                    <span class="grid size-[84px] flex-none place-items-center rounded-[22px] bg-brand text-white"><x-customer.icon :name="$category['icon']" :size="42" class="[stroke-width:1.6]" /></span>
                @endif
                <div class="flex flex-[1_1_420px] flex-col gap-2">
                    <h1 class="text-[clamp(30px,4vw,44px)] font-extrabold leading-tight tracking-[-0.03em]">{{ $category['name'] }}</h1>
                    <p class="max-w-[640px] text-[17px] leading-relaxed text-body">Choose the service that fits your job. A verified pro inspects first and sends a quote for you to approve before any work starts.</p>
                </div>
                <div class="flex flex-none flex-col gap-1 rounded-2xl border border-line bg-canvas px-[22px] py-[18px]">
                    <span class="text-[13px] font-semibold text-muted">Booking deposit</span>
                    <span class="text-[28px] font-extrabold tracking-[-0.02em]">@if ($depositVaries)<span class="text-base font-semibold text-body">from </span>@endif{{ $deposit }}</span>
                    <span class="text-[13px] text-body">Credited to your final bill</span>
                </div>
            </div>
        </div>
    </section>

    <section class="wrap flex flex-wrap items-start gap-8 pb-24 pt-10">
        <div class="flex min-w-0 flex-[999_1_560px] flex-col gap-5">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-2xl font-extrabold tracking-[-0.02em]">Choose a service</h2>
                <span class="text-sm text-muted">{{ count($services) }} {{ Str::plural('service', count($services)) }}</span>
            </div>

            @if (! $services)
                <div class="card flex flex-col items-center gap-3 px-6 py-12 text-center">
                    <span class="grid size-16 place-items-center rounded-full bg-brand-tint text-brand"><x-customer.icon :name="$category['icon']" :size="30" /></span>
                    <h3 class="text-lg font-bold">No services here yet</h3>
                    <p class="max-w-[380px] text-[15px] text-body">We're adding pros for this category. Browse other services in the meantime.</p>
                    <a href="{{ route('customer.services.index') }}" class="btn-brand-outline mt-2 min-h-[46px] px-5">Browse all services</a>
                </div>
            @else
                <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,280px),1fr))] gap-4">
                    @foreach ($services as $service)
                        <article class="lift flex flex-col gap-3.5 rounded-[18px] border border-line bg-white p-[22px]">
                            <div class="flex items-start gap-3.5">
                                @if ($service['image'])
                                    <img src="{{ $service['image'] }}" alt="" loading="lazy" class="size-11 flex-none rounded-xl object-cover">
                                @else
                                    <span class="grid size-11 flex-none place-items-center rounded-xl bg-brand-tint text-brand"><x-customer.icon :name="$service['icon']" :size="22" /></span>
                                @endif
                                <div class="flex min-w-0 flex-col gap-1.5">
                                    <h3 class="text-[17px] font-bold leading-snug">{{ $service['name'] }}</h3>
                                    @if ($service['tags'])
                                        <p class="text-sm leading-[1.55] text-body">{{ Str::ucfirst(implode(', ', $service['tags'])) }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="mt-auto flex items-center justify-between gap-3 border-t border-hairline pt-3.5">
                                <span class="text-[13px] text-body">Deposit <strong class="text-ink">{{ $service['deposit'] }}</strong></span>
                                <a href="{{ $service['href'] }}" class="btn-cta min-h-11 px-[18px] text-sm" aria-label="Book {{ $service['name'] }}">Book<x-customer.icon name="arrow-right" :size="16" /></a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>

        <aside class="flex min-w-0 flex-[1_1_300px] flex-col gap-4">
            <div class="card flex flex-col gap-4 p-6">
                <h2 class="text-lg font-bold">How pricing works</h2>
                @foreach ([
                    ['Deposit now.', ($depositVaries ? 'A deposit from '.$deposit : 'A '.$deposit.' deposit').' confirms your booking and is credited to your bill.'],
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
                @if ($fallbackService)
                    <p class="text-sm leading-[1.55] text-body">Choose <strong class="text-ink">{{ $fallbackService['name'] }}</strong> and describe the problem. Your pro will diagnose it on site.</p>
                    <a href="{{ $fallbackService['href'] }}" class="btn-brand-outline min-h-[46px]">Book {{ Str::lower($fallbackService['name']) }}</a>
                @else
                    <p class="text-sm leading-[1.55] text-body">Pick the closest match and describe the problem. Your pro will diagnose it on site, or ask our team for help.</p>
                    <a href="{{ route('customer.support.index') }}" class="btn-brand-outline min-h-[46px]">Contact support</a>
                @endif
            </div>
        </aside>
    </section>
</x-customer.layout>
