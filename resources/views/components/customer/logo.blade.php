@props(['inverse' => false])
<a href="{{ route('customer.home') }}" {{ $attributes->class(['flex items-center gap-2.5 no-underline', 'text-white' => $inverse, 'text-ink' => ! $inverse]) }}>
    <span @class(['grid size-10 place-items-center rounded-xl', 'bg-white text-brand' => $inverse, 'bg-brand text-white' => ! $inverse])>
        <x-customer.icon name="logo" :size="22" class="[stroke-width:2.2]" />
    </span>
    <span class="text-xl font-extrabold">Grab A Hand</span>
</a>
