@props(['results', 'search', 'clearHref'])
{{-- Search results: matching categories and services, or an empty state. Used on Home and Services. --}}
<section class="wrap flex flex-col gap-10 pb-24 pt-12">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-[clamp(24px,2.6vw,30px)] font-extrabold tracking-[-0.025em]">Results for “{{ $search }}”</h2>
        <a href="{{ $clearHref }}" class="btn-outline min-h-11 px-4 text-sm"><x-customer.icon name="x" :size="16" />Clear search</a>
    </div>

    @if (! $results['categories'] && ! $results['services'])
        <div class="card flex flex-col items-center gap-3 px-6 py-14 text-center">
            <span class="grid size-[72px] place-items-center rounded-full bg-brand-tint text-brand"><x-customer.icon name="search" :size="34" /></span>
            <h3 class="text-lg font-bold">No services or categories found</h3>
            <p class="max-w-[420px] text-[15px] text-body">We couldn’t find anything for “{{ $search }}”. Try different keywords, or browse all services.</p>
            <a href="{{ route('customer.services.index') }}" class="btn-cta mt-2 min-h-[46px] px-5">Browse all services</a>
        </div>
    @endif

    @if ($results['categories'])
        <div class="flex flex-col gap-4">
            <h3 class="text-lg font-bold">Categories <span class="font-semibold text-muted">({{ count($results['categories']) }})</span></h3>
            <x-customer.category-grid :categories="$results['categories']" />
        </div>
    @endif

    @if ($results['services'])
        <div class="flex flex-col gap-4">
            <h3 class="text-lg font-bold">Services <span class="font-semibold text-muted">({{ count($results['services']) }})</span></h3>
            <ul class="card divide-y divide-hairline overflow-hidden">
                @foreach ($results['services'] as $service)
                    <li>
                        <a href="{{ $service['href'] }}" class="row-hover flex min-h-[72px] items-center gap-4 px-5 py-3.5 text-ink">
                            <span class="grid size-11 flex-none place-items-center rounded-xl bg-brand-tint text-brand"><x-customer.icon :name="$service['icon']" :size="22" /></span>
                            <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                                <span class="font-bold">{{ $service['name'] }}</span>
                                <span class="truncate text-[13px] text-muted">{{ $service['parent'] }}</span>
                            </span>
                            <span class="hidden text-sm text-body sm:inline">Deposit {{ $service['deposit'] }}</span>
                            <x-customer.icon name="chevron-right" :size="18" class="text-muted" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
