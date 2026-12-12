@props(['eyebrow', 'title', 'text' => null, 'center' => false])
{{-- Home page section heading: small uppercase eyebrow, large title, optional lead line. --}}
<div {{ $attributes->class(['flex flex-col gap-2.5', 'items-center text-center' => $center]) }}>
    <span class="text-xs font-bold uppercase tracking-[.14em] text-cta">{{ $eyebrow }}</span>
    <h2 class="max-w-[720px] text-[clamp(28px,3.4vw,40px)] font-extrabold leading-[1.12] tracking-[-0.03em] text-balance">{{ $title }}</h2>
    @if ($text)
        <p class="text-base text-body">{{ $text }}</p>
    @endif
</div>
