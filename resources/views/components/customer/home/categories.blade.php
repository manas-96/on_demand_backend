@props(['categories'])
@php
    $featured = array_slice($categories, 0, 6);
    $more = array_slice($categories, 6);
    $tones = ['bg-blue-50 text-blue-600', 'bg-emerald-50 text-emerald-600', 'bg-amber-50 text-amber-600', 'bg-violet-50 text-violet-600', 'bg-rose-50 text-rose-500', 'bg-cyan-50 text-cyan-600'];
@endphp
{{-- "What do you need help with?": the first six categories as cards, the rest as chips. --}}
<section class="bg-white py-18">
    <div class="wrap flex flex-col gap-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <x-customer.home.heading eyebrow="Start here" title="What do you need help with?" text="Select a service to begin. You don't need to know the technical details." />
            <a href="{{ route('customer.services.index') }}" class="link inline-flex min-h-11 items-center gap-1.5 font-bold">See all services<x-customer.icon name="arrow-right" :size="18" /></a>
        </div>

        @if ($categories)
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-6">
                @foreach ($featured as $i => $category)
                    <a href="{{ $category['href'] }}" class="lift group relative flex flex-col gap-4 rounded-[18px] border border-line bg-white p-4 text-ink sm:p-5">
                        <x-customer.icon name="arrow-right" :size="16" class="absolute right-4 top-4 -rotate-45 text-subtle group-hover:text-cta" />
                        <span class="grid size-12 place-items-center rounded-[14px] {{ $tones[$i % count($tones)] }}"><x-customer.icon :name="$category['icon']" :size="24" /></span>
                        <span class="flex min-w-0 flex-col gap-1">
                            <span title="{{ $category['name'] }}" class="line-clamp-2 text-[15px] font-bold leading-snug">{{ $category['name'] }}</span>
                            <span class="line-clamp-2 text-xs leading-normal text-muted">
                                {{ $category['service_names'] ? implode(', ', array_slice($category['service_names'], 0, 2)) : $category['services_count'].' '.Str::plural('service', $category['services_count']) }}
                            </span>
                        </span>
                    </a>
                @endforeach
            </div>

            @if ($more)
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="mr-1 text-muted">Looking for something else?</span>
                    @foreach ($more as $category)
                        <a href="{{ $category['href'] }}" class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-line bg-white px-3 font-semibold hover:border-cta hover:text-cta">
                            {{ $category['name'] }}<x-customer.icon name="arrow-right" :size="14" class="-rotate-45" />
                        </a>
                    @endforeach
                </div>
            @endif
        @else
            <p class="card p-8 text-center text-body">Services are coming soon. Please check back shortly.</p>
        @endif
    </div>
</section>
