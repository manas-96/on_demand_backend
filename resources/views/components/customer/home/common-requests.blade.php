@props(['services'])
@php
    $gradients = [
        'from-blue-50 to-indigo-200 text-blue-600',
        'from-emerald-50 to-teal-200 text-emerald-600',
        'from-amber-50 to-yellow-200 text-amber-600',
        'from-violet-50 to-purple-200 text-violet-600',
    ];
@endphp
{{-- Popular services as quick-start cards straight into the booking form. --}}
@if ($services)
    <section class="bg-white py-20">
        <div class="wrap flex flex-col gap-10">
            <x-customer.home.heading eyebrow="Need inspiration?" title="Common requests, made easier" text="Skip the browsing and jump straight into a request." />
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (array_slice($services, 0, 4) as $i => $service)
                    <a href="{{ $service['href'] }}" class="lift group flex flex-col overflow-hidden rounded-[20px] border border-line bg-white text-ink">
                        <span class="relative grid h-24 place-items-center sm:h-32 bg-gradient-to-br {{ $gradients[$i % count($gradients)] }}">
                            <x-customer.icon :name="$service['icon']" :size="44" class="[stroke-width:1.5]" />
                            <span class="absolute bottom-3 left-4 max-w-[calc(100%-2rem)] truncate rounded-md bg-white px-2 py-1 text-[11px] font-bold uppercase tracking-[.06em] text-ink">{{ $service['category'] }}</span>
                        </span>
                        <span class="flex flex-1 flex-col gap-2 p-5">
                            <span class="text-base font-bold leading-snug">{{ $service['label'] }}</span>
                            <span class="text-sm leading-relaxed text-body">Book with a {{ $service['deposit'] }} deposit, credited to your final bill.</span>
                            <span class="mt-auto inline-flex items-center gap-1.5 pt-2 text-sm font-bold text-cta">Book this service<x-customer.icon name="arrow-right" :size="16" class="transition-transform group-hover:translate-x-0.5" /></span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
