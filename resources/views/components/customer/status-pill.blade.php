@props(['tone' => 'blue', 'label', 'size' => 'sm'])
{{-- Tones: amber (needs you), blue (in progress), slate (waiting), green (done), orange (money due), red (cancelled). --}}
@php
    $tones = [
        'amber' => 'bg-amber-100 text-amber-800',
        'blue' => 'bg-brand-tint text-brand-dark',
        'slate' => 'bg-hairline text-slate-700',
        'green' => 'bg-green-100 text-green-800',
        'orange' => 'bg-orange-100 text-orange-800',
        'red' => 'bg-red-100 text-red-800',
    ];
@endphp
<span {{ $attributes->class([
    'inline-flex items-center gap-1.5 rounded-full font-bold whitespace-nowrap',
    $tones[$tone] ?? $tones['blue'],
    'px-2.5 py-1 text-xs' => $size === 'sm',
    'px-3 py-1.5 text-[13px]' => $size === 'md',
]) }}><span class="size-[7px] rounded-full bg-current"></span>{{ $label }}</span>
