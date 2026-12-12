@props(['slides'])
{{-- Banner carousel: the customer's ongoing bookings first, then promotions. --}}
@if ($slides)
    <section class="wrap pt-10" aria-roledescription="carousel" aria-label="Highlights">
        <div x-data="carousel({{ count($slides) }})" x-on:mouseenter="paused = true" x-on:mouseleave="paused = false"
             x-on:focusin="paused = true" x-on:focusout="paused = false"
             x-on:touchstart.passive="onTouchStart($event)" x-on:touchend="onTouchEnd($event)"
             class="relative overflow-hidden rounded-[28px]">
            <div class="flex transition-transform duration-500 ease-out motion-reduce:transition-none" x-bind:style="`transform: translateX(-${index * 100}%)`">
                @foreach ($slides as $i => $slide)
                    <article aria-roledescription="slide" aria-label="{{ $i + 1 }} of {{ count($slides) }}"
                             @if ($i > 0) inert @endif x-bind:inert="index !== {{ $i }}"
                             @class([
                                 'relative flex min-h-[240px] w-full flex-none items-end overflow-hidden p-[clamp(24px,4vw,48px)] text-white',
                                 'bg-night' => $slide['kind'] === 'booking',
                                 'bg-gradient-to-br from-brand to-brand-deep' => $slide['kind'] === 'promo' && ! $slide['image'],
                                 'bg-night bg-cover bg-center' => $slide['kind'] === 'promo' && $slide['image'],
                             ])
                             @if ($slide['image']) style="background-image: linear-gradient(90deg, rgba(15,23,42,.85), rgba(15,23,42,.35)), url('{{ $slide['image'] }}')" @endif>
                        @unless ($slide['image'])
                            <span aria-hidden="true" class="absolute -right-10 -top-16 size-[260px] rounded-full bg-white/8"></span>
                            <span aria-hidden="true" class="absolute -bottom-24 right-24 size-[200px] rounded-full bg-white/6"></span>
                        @endunless
                        <div class="relative flex max-w-[560px] flex-col gap-3">
                            @if ($slide['badge'])
                                <span @class([
                                    'self-start rounded-full px-3 py-[5px] text-xs font-bold uppercase tracking-[.06em]',
                                    'bg-cta text-white' => $slide['kind'] === 'booking',
                                    'bg-white/15 text-white' => $slide['kind'] === 'promo',
                                ])>{{ $slide['badge'] }}</span>
                            @endif
                            <h2 class="text-[clamp(24px,3vw,34px)] font-extrabold leading-tight tracking-[-0.025em]">{{ $slide['title'] }}</h2>
                            @if ($slide['subtitle'])
                                <p class="text-base leading-relaxed text-white/85">{{ $slide['subtitle'] }}</p>
                            @endif
                            <a href="{{ $slide['href'] }}" @class([
                                'mt-1.5 min-h-[48px] self-start px-6',
                                'btn-cta' => $slide['kind'] === 'promo',
                                'press inline-flex items-center gap-2 rounded-xl bg-white font-bold text-ink hover:bg-line' => $slide['kind'] === 'booking',
                            ])>{{ $slide['cta'] }}<x-customer.icon name="arrow-right" :size="18" /></a>
                        </div>
                    </article>
                @endforeach
            </div>

            @if (count($slides) > 1)
                <div class="absolute right-4 top-4 flex gap-2">
                    <button type="button" x-on:click="prev()" aria-label="Previous slide" class="press grid size-11 cursor-pointer place-items-center rounded-full bg-white/15 text-white backdrop-blur hover:bg-white/25"><x-customer.icon name="chevron-left" /></button>
                    <button type="button" x-on:click="next()" aria-label="Next slide" class="press grid size-11 cursor-pointer place-items-center rounded-full bg-white/15 text-white backdrop-blur hover:bg-white/25"><x-customer.icon name="chevron-right" /></button>
                </div>
                <div class="absolute bottom-4 right-6 flex gap-1">
                    @foreach ($slides as $i => $slide)
                        <button type="button" x-on:click="go({{ $i }})" aria-label="Go to slide {{ $i + 1 }}" x-bind:aria-current="index === {{ $i }}"
                                class="grid size-6 cursor-pointer place-items-center">
                            <span class="block h-2 rounded-full transition-all" x-bind:class="index === {{ $i }} ? 'w-6 bg-white' : 'w-2 bg-white/45'"></span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endif
