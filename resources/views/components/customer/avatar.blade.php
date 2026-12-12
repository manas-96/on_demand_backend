@props(['initials', 'tone' => 'peach', 'size' => 48, 'src' => null])
@php
    $tones = [
        'peach' => 'bg-peach text-peach-ink',
        'blue' => 'bg-brand-tint text-brand-dark',
        'green' => 'bg-green-100 text-green-800',
    ];
@endphp
@if ($src)
    <img src="{{ $src }}" alt="" {{ $attributes->class('flex-none rounded-full object-cover') }} style="width: {{ $size }}px; height: {{ $size }}px">
@else
    <span {{ $attributes->class(['grid flex-none place-items-center rounded-full font-extrabold', $tones[$tone] ?? $tones['peach']]) }}
          style="width: {{ $size }}px; height: {{ $size }}px; font-size: {{ round($size * 0.3) }}px">{{ $initials }}</span>
@endif
