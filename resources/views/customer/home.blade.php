<x-customer.layout :title="$search !== '' ? 'Search: '.$search : 'Book trusted home services'" active="home" :customer="$customer" footer>
    @if ($customer)
        {{-- Signed in: greeting and location, as at the top of the app's home tab --}}
        <section class="border-b border-line bg-white">
            <div class="wrap flex flex-col gap-6 py-10">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="flex flex-col gap-1.5">
                        <h1 class="text-[clamp(28px,3.4vw,40px)] font-extrabold tracking-[-0.03em]">Hello, {{ $customer['first_name'] }} 👋</h1>
                        @if ($location)
                            <a href="{{ route('customer.addresses.index') }}" class="inline-flex min-h-8 items-center gap-1.5 self-start text-[15px] text-body hover:text-ink">
                                <x-customer.icon name="pin" :size="16" class="text-cta" />{{ $location }}
                            </a>
                        @else
                            <a href="{{ route('customer.addresses.index') }}" class="link inline-flex min-h-8 items-center gap-1.5 self-start text-[15px] font-semibold">
                                <x-customer.icon name="plus" :size="16" />Add your address
                            </a>
                        @endif
                    </div>
                    <p class="text-[15px] text-body">What can we help you with today?</p>
                </div>
                <x-customer.home-search :value="$search" compact />
            </div>
        </section>
    @else
        {{-- Guests: hero --}}
        <section class="border-b border-line bg-white">
            <div class="wrap flex flex-wrap items-center gap-14 pb-22 pt-18">
                <div class="flex min-w-0 flex-[1_1_480px] flex-col gap-6">
                    <span class="inline-flex items-center gap-2 self-start rounded-full bg-brand-tint px-3.5 py-1.5 text-[13px] font-bold text-brand-dark">
                        <span class="size-2 rounded-full bg-brand"></span>Vetted pros, booked in minutes
                    </span>
                    <h1 class="text-[clamp(38px,5vw,60px)] font-extrabold leading-[1.04] tracking-[-0.035em]">Reliable help for every job around your home.</h1>
                    <p class="max-w-[540px] text-lg leading-relaxed text-body">Tell us what needs fixing, pay a small deposit, and a verified professional comes to you. You approve the quote before any work begins.</p>

                    <x-customer.home-search :value="$search" />

                    @if ($popular)
                        <div class="flex flex-wrap items-center gap-2 text-sm text-body">
                            <span class="mr-1 font-semibold">Popular:</span>
                            @foreach ($popular as $service)
                                <a href="{{ $service['href'] }}" class="rounded-full border border-line bg-white px-3.5 py-[7px] font-medium text-ink hover:border-line-strong">{{ $service['label'] }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Illustration: a live booking card stack --}}
                <div aria-hidden="true" class="dot-grid flex min-w-0 flex-[1_1_420px] flex-col gap-4 rounded-[28px] p-[clamp(20px,3vw,36px)]">
                    <div class="flex flex-col gap-[18px] rounded-[20px] bg-white p-[22px] shadow-[0_20px_40px_rgba(15,23,42,.22)]">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex flex-col gap-1">
                                <span class="text-xs font-semibold tracking-[.04em] text-muted">BOOKING #GAH-10482</span>
                                <span class="text-lg font-bold">Leak repair · Plumbing</span>
                            </div>
                            <x-customer.status-pill tone="blue" label="Pro on the way" />
                        </div>
                        <div class="flex items-center gap-3.5">
                            <x-customer.avatar initials="MR" />
                            <div class="flex flex-1 flex-col gap-0.5">
                                <span class="font-bold">Marcus R.</span>
                                <span class="text-[13px] text-body">Licensed plumber · ★ 4.9</span>
                            </div>
                            <div class="flex flex-col gap-0.5 text-right">
                                <span class="text-[22px] font-extrabold text-brand-dark">12 min</span>
                                <span class="text-xs text-muted">arrival</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-5 gap-1.5">
                            @foreach ([1, 1, 1, 0, 0] as $filled)
                                <span @class(['h-1.5 rounded-[3px]', 'bg-brand' => $filled, 'bg-line' => ! $filled])></span>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex w-[min(100%,330px)] flex-col gap-3 self-end rounded-[20px] bg-white p-5 shadow-[0_20px_40px_rgba(15,23,42,.22)]">
                        <div class="flex items-center gap-2.5">
                            <span class="grid size-8 place-items-center rounded-[10px] bg-brand-tint text-brand"><x-customer.icon name="receipt" :size="18" /></span>
                            <span class="font-bold">Quote ready to approve</span>
                        </div>
                        <div class="flex justify-between text-sm text-body"><span>Replace P-trap</span><span>$96.00</span></div>
                        <div class="flex justify-between text-sm text-body"><span>Labour · 1.5 h</span><span>$90.00</span></div>
                        <div class="h-px bg-line"></div>
                        <div class="flex justify-between font-extrabold"><span>Total</span><span>$186.00</span></div>
                    </div>
                    <div class="inline-flex items-center gap-2.5 self-start rounded-full bg-white px-4 py-2.5 text-sm font-bold shadow-[0_12px_28px_rgba(15,23,42,.2)]">
                        <span class="grid size-6 place-items-center rounded-full bg-green-100 text-green-700"><x-customer.icon name="check" :size="14" class="[stroke-width:3]" /></span>
                        Deposit paid · $49.00
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if ($results !== null)
        {{-- Search results replace the home sections, as in the app --}}
        <x-customer.search-results :results="$results" :search="$search" :clear-href="route('customer.home')" />
    @else
        {{-- Banner carousel: the customer's ongoing bookings first, then promotions --}}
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

        {{-- Categories --}}
        <section class="wrap pb-6 pt-16">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-col gap-2">
                    <h2 class="text-[clamp(28px,3vw,36px)] font-extrabold tracking-[-0.025em]">Service categories</h2>
                    <p class="text-base text-body">Pick a category to see what our pros can take care of.</p>
                </div>
                <a href="{{ route('customer.services.index') }}" class="link inline-flex min-h-11 items-center gap-1.5 font-bold">View all services<x-customer.icon name="arrow-right" :size="18" /></a>
            </div>
            @if ($categories)
                <x-customer.category-grid :categories="$categories" />
            @else
                <p class="card p-8 text-center text-body">Services are coming soon. Please check back shortly.</p>
            @endif
        </section>

        @unless ($customer)
            {{-- How it works --}}
            <section class="wrap py-18">
                <div class="mb-8 flex max-w-[640px] flex-col gap-2">
                    <span class="text-[13px] font-bold tracking-[.06em] text-brand-dark">HOW IT WORKS</span>
                    <h2 class="text-[clamp(28px,3vw,36px)] font-extrabold tracking-[-0.025em]">Clear steps, no surprises on price</h2>
                </div>
                <ol class="grid grid-cols-[repeat(auto-fit,minmax(240px,1fr))] gap-4">
                    @foreach ([
                        ['Describe the job', 'Choose a service, add details and photos, and pick a time that suits you.'],
                        ['Pay a booking deposit', 'A small deposit confirms your request and is credited against your final bill.'],
                        ['Approve the quote', 'Your pro inspects the job and sends an itemised quote. Work starts only after you approve.'],
                        ['Pay the balance', "When the job is done, pay what's left, add a tip if you like, and rate your pro."],
                    ] as $i => [$heading, $text])
                        <li class="card flex flex-col gap-3.5 p-7">
                            <span class="grid size-10 place-items-center rounded-xl bg-brand font-extrabold text-white">{{ $i + 1 }}</span>
                            <h3 class="text-[19px] font-bold">{{ $heading }}</h3>
                            <p class="text-[15px] leading-relaxed text-body">{{ $text }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endunless

        {{-- Demo videos --}}
        @if ($videos)
            <section class="wrap pb-6 pt-16" x-data="videoPlayer">
                <div class="mb-8 flex flex-col gap-2">
                    <h2 class="text-[clamp(28px,3vw,36px)] font-extrabold tracking-[-0.025em]">Watch service demos</h2>
                    <p class="text-base text-body">See what a visit looks like before you book.</p>
                </div>
                <div class="grid grid-cols-[repeat(auto-fill,minmax(300px,1fr))] gap-5">
                    @foreach ($videos as $video)
                        <button type="button" x-on:click="open(@js($video))" class="lift flex cursor-pointer flex-col overflow-hidden rounded-[20px] border border-line bg-white text-left text-ink">
                            <span class="relative grid aspect-video w-full place-items-center bg-sky bg-cover bg-center"
                                  @if ($video['thumbnail']) style="background-image: url('{{ $video['thumbnail'] }}')" @endif>
                                <span class="grid size-[60px] place-items-center rounded-full bg-white text-brand shadow-[0_8px_20px_rgba(15,23,42,.15)]"><x-customer.icon name="play" :size="24" /></span>
                            </span>
                            <span class="flex flex-col gap-1 px-5 py-[18px]">
                                <span class="text-base font-bold">{{ $video['title'] }}</span>
                                <span class="text-[13px] text-muted">{{ $video['category'] }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>

                <dialog x-ref="dialog" x-on:close="onClosed()" x-on:click.self="close()" aria-label="Service demo video"
                        class="m-auto w-[min(960px,calc(100vw-32px))] overflow-visible bg-transparent p-0 backdrop:bg-slate-900/75">
                    <div class="flex flex-col gap-3">
                        <div class="flex items-center justify-between gap-3 text-white">
                            <span class="truncate font-bold" x-text="video?.title"></span>
                            <button type="button" x-on:click="close()" aria-label="Close video" class="press grid size-11 flex-none cursor-pointer place-items-center rounded-full bg-white/15 hover:bg-white/25"><x-customer.icon name="x" /></button>
                        </div>
                        <div class="aspect-video w-full overflow-hidden rounded-2xl bg-black">
                            <template x-if="embedUrl">
                                <iframe x-bind:src="embedUrl" x-bind:title="video?.title" class="size-full" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
                            </template>
                            <template x-if="video && !embedUrl">
                                <video x-bind:src="video.src" controls autoplay class="size-full"></video>
                            </template>
                        </div>
                    </div>
                </dialog>
            </section>
        @endif

        @unless ($customer)
            {{-- Trust row --}}
            <section class="wrap py-18">
                <div class="grid grid-cols-[repeat(auto-fit,minmax(240px,1fr))] gap-7 rounded-3xl border border-line bg-white p-9">
                    @foreach ([
                        ['shield-check', 'Vetted professionals', 'Every pro is reviewed and approved before taking jobs.'],
                        ['receipt', 'Itemised quotes', 'See every line before you approve. Extra work needs your OK.'],
                        ['lock', 'Secure payments', 'Cards are processed by Stripe. We never store your card number.'],
                        ['help', 'Real support', 'Open a ticket from any booking and talk to our team.'],
                    ] as [$icon, $heading, $text])
                        <div class="flex items-start gap-3.5">
                            <span class="grid size-11 flex-none place-items-center rounded-xl bg-brand-tint text-brand"><x-customer.icon :name="$icon" :size="22" /></span>
                            <div class="flex flex-col gap-1">
                                <span class="font-bold">{{ $heading }}</span>
                                <span class="text-sm leading-normal text-body">{{ $text }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endunless

        {{-- App band --}}
        <section @class(['wrap pb-24', 'pt-16' => (bool) $customer])>
            <div class="flex flex-wrap items-center gap-10 rounded-[28px] bg-brand-tint p-[clamp(28px,5vw,56px)]">
                <div class="flex flex-[1_1_420px] flex-col gap-3.5">
                    <h2 class="text-[clamp(26px,3vw,36px)] font-extrabold tracking-[-0.025em]">Track your pro from your phone</h2>
                    <p class="max-w-[460px] text-base leading-relaxed text-body">Get live status updates, chat with your technician and pay in a tap with the Grab A Hand app.</p>
                    <div class="mt-2 flex flex-wrap gap-3">
                        @foreach ([['Download on the', 'App Store'], ['Get it on', 'Google Play']] as [$small, $store])
                            <a href="#" class="press inline-flex min-h-[54px] flex-col justify-center rounded-xl bg-ink px-[22px] text-white">
                                <span class="text-[11px] text-line-strong">{{ $small }}</span>
                                <span class="text-base font-bold">{{ $store }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
                <div aria-hidden="true" class="flex max-w-[420px] flex-[1_1_340px] flex-col gap-3">
                    @foreach ([
                        ['pin', 'bg-brand-tint text-brand', 'Marcus is on the way', 'Arriving in about 12 minutes', ''],
                        ['receipt', 'bg-amber-100 text-amber-700', 'Your quote is ready', 'Review and approve to start work', 'ml-6'],
                        ['check', 'bg-green-100 text-green-700', 'Payment received', 'Your invoice is ready to download', ''],
                    ] as [$icon, $tone, $heading, $text, $offset])
                        <div class="flex items-center gap-3 rounded-2xl bg-white px-4 py-3.5 shadow-[0_8px_20px_rgba(15,23,42,.06)] {{ $offset }}">
                            <span class="grid size-9 place-items-center rounded-[10px] {{ $tone }}"><x-customer.icon :name="$icon" :size="18" /></span>
                            <div class="flex flex-col"><span class="text-sm font-bold">{{ $heading }}</span><span class="text-[13px] text-muted">{{ $text }}</span></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-customer.layout>
