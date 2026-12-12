@props(['categories'])
{{-- Parent category cards: photo or icon, name, number of services and the booking deposit. --}}
<div class="grid grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-4">
    @foreach ($categories as $category)
        <a href="{{ $category['href'] }}" class="lift flex items-center gap-4 rounded-[18px] border border-line bg-white p-5 text-ink">
            @if ($category['image'])
                <img src="{{ $category['image'] }}" alt="" loading="lazy" class="size-[54px] flex-none rounded-[14px] object-cover">
            @else
                <span class="grid size-[54px] flex-none place-items-center rounded-[14px] bg-brand-tint text-brand"><x-customer.icon :name="$category['icon']" :size="26" /></span>
            @endif
            <span class="flex min-w-0 flex-col gap-[3px]">
                <span class="line-clamp-2 text-base font-bold leading-snug">{{ $category['name'] }}</span>
                <span class="text-[13px] text-muted">{{ $category['services_count'] }} {{ Str::plural('service', $category['services_count']) }} · deposit {{ $category['deposit'] }}</span>
            </span>
        </a>
    @endforeach
</div>
