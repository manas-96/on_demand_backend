<x-customer.layout :title="$search !== '' ? 'Search services: '.$search : 'All services'" active="services" :customer="$customer" footer>
    <section class="border-b border-line bg-white">
        <div class="wrap flex flex-col gap-6 pb-8 pt-12">
            <nav aria-label="Breadcrumb" class="flex gap-2 text-sm text-muted">
                <a href="{{ route('customer.home') }}" class="text-body hover:text-ink">Home</a><span aria-hidden="true">/</span><span aria-current="page" class="font-semibold text-ink">Services</span>
            </nav>
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="flex max-w-[620px] flex-col gap-2">
                    <h1 class="text-[clamp(32px,4vw,44px)] font-extrabold tracking-[-0.03em]">All services</h1>
                    <p class="text-[17px] leading-relaxed text-body">{{ count($categories) }} {{ Str::plural('category', count($categories)) }} and {{ $servicesTotal }} {{ Str::plural('service', $servicesTotal) }}. Choose a category to see the jobs our pros handle and the booking deposit.</p>
                </div>
                <form method="GET" action="{{ route('customer.services.index') }}" role="search" class="flex min-w-0 flex-[0_1_420px] gap-2">
                    @if ($view === 'list')
                        <input type="hidden" name="view" value="list">
                    @endif
                    <label class="flex min-h-[52px] min-w-0 flex-1 items-center gap-2.5 rounded-[14px] border border-line-strong bg-white px-4 text-muted focus-within:outline-2 focus-within:outline-brand">
                        <x-customer.icon name="search" />
                        <input type="search" name="q" value="{{ $search }}" maxlength="100" aria-label="Search services" placeholder="Search services, e.g. AC or cleaning" class="w-full min-w-0 bg-transparent text-[15px] text-ink outline-none">
                    </label>
                    <button type="submit" class="btn-cta min-h-[52px] px-5">Search</button>
                </form>
            </div>
        </div>
    </section>

    @if ($results !== null)
        <x-customer.search-results :results="$results" :search="$search" :clear-href="route('customer.services.index', $view === 'list' ? ['view' => 'list'] : [])" />
    @else
        <section class="wrap pb-24 pt-10">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-bold">Service categories</h2>
                {{-- Grid / list switch, as in the app's Services tab --}}
                <div class="flex rounded-xl border border-line-strong bg-white p-1" role="group" aria-label="Layout">
                    @foreach (['grid' => ['Grid', 'grid'], 'list' => ['List', 'list']] as $mode => [$label, $icon])
                        <a href="{{ route('customer.services.index', $mode === 'list' ? ['view' => 'list'] : []) }}" @if ($view === $mode) aria-current="true" @endif
                           @class([
                               'inline-flex min-h-10 items-center gap-1.5 rounded-lg px-3.5 text-sm font-semibold',
                               'bg-brand text-white' => $view === $mode,
                               'text-slate-700 hover:bg-canvas' => $view !== $mode,
                           ])><x-customer.icon :name="$icon" :size="16" />{{ $label }}</a>
                    @endforeach
                </div>
            </div>

            @if (! $categories)
                <p class="rounded-[20px] border border-dashed border-line-strong bg-white p-10 text-center text-body">Services are coming soon. Please check back shortly.</p>
            @elseif ($view === 'list')
                <ul class="card divide-y divide-hairline overflow-hidden">
                    @foreach ($categories as $category)
                        <li>
                            <a href="{{ $category['href'] }}" class="row-hover flex items-center gap-4 px-5 py-4 text-ink">
                                @if ($category['image'])
                                    <img src="{{ $category['image'] }}" alt="" loading="lazy" class="size-14 flex-none rounded-[14px] object-cover">
                                @else
                                    <span class="grid size-14 flex-none place-items-center rounded-[14px] bg-brand-tint text-brand"><x-customer.icon :name="$category['icon']" :size="26" /></span>
                                @endif
                                <span class="flex min-w-0 flex-1 flex-col gap-1">
                                    <span class="font-bold">{{ $category['name'] }}</span>
                                    <span class="truncate text-[13px] text-body">{{ implode(' · ', $category['service_names']) }}@if ($category['more_services']) · +{{ $category['more_services'] }} more @endif</span>
                                </span>
                                <span class="hidden flex-none flex-col items-end gap-0.5 text-right sm:flex">
                                    <span class="text-sm font-bold">{{ $category['services_count'] }} {{ Str::plural('service', $category['services_count']) }}</span>
                                    <span class="text-[13px] text-muted">deposit {{ $category['deposit'] }}</span>
                                </span>
                                <x-customer.icon name="chevron-right" class="flex-none text-subtle" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,320px),1fr))] gap-5">
                    @foreach ($categories as $category)
                        <a href="{{ $category['href'] }}" class="lift card flex flex-col gap-[18px] p-6 text-ink">
                            <div class="flex items-center gap-3.5">
                                @if ($category['image'])
                                    <img src="{{ $category['image'] }}" alt="" loading="lazy" class="size-[54px] flex-none rounded-[14px] object-cover">
                                @else
                                    <span class="grid size-[54px] flex-none place-items-center rounded-[14px] bg-brand-tint text-brand"><x-customer.icon :name="$category['icon']" :size="26" /></span>
                                @endif
                                <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                                    <span class="line-clamp-2 text-lg font-bold leading-snug">{{ $category['name'] }}</span>
                                    <span class="text-[13px] text-muted">{{ $category['services_count'] }} {{ Str::plural('service', $category['services_count']) }} · deposit {{ $category['deposit'] }}</span>
                                </div>
                                <x-customer.icon name="chevron-right" class="flex-none text-subtle" />
                            </div>
                            @if ($category['service_names'])
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($category['service_names'] as $name)
                                        <span class="rounded-lg bg-hairline px-2.5 py-[5px] text-[13px] text-slate-700">{{ $name }}</span>
                                    @endforeach
                                    @if ($category['more_services'])
                                        <span class="rounded-lg px-1.5 py-[5px] text-[13px] font-semibold text-brand-dark">+{{ $category['more_services'] }} more</span>
                                    @endif
                                </div>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif

            <div class="mt-10 flex flex-wrap items-center justify-between gap-5 rounded-[20px] bg-brand-tint px-8 py-7">
                <div class="flex flex-col gap-1">
                    <span class="text-lg font-bold">Can't find what you need?</span>
                    <span class="text-[15px] text-body">Tell our team about the job and we'll point you to the right service.</span>
                </div>
                <a href="{{ route('customer.support.index') }}" class="btn-brand-outline min-h-12 px-[22px]">Contact support</a>
            </div>
        </section>
    @endif
</x-customer.layout>
