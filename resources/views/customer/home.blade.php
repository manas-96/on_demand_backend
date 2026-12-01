<x-customer.layout title="Book trusted home services" active="home" :customer="$customer" footer>
    {{-- Hero --}}
    <section class="border-b border-line bg-white">
        <div class="wrap flex flex-wrap items-center gap-14 pb-22 pt-18">
            <div class="flex min-w-0 flex-[1_1_480px] flex-col gap-6">
                <span class="inline-flex items-center gap-2 self-start rounded-full bg-brand-tint px-3.5 py-1.5 text-[13px] font-bold text-brand-dark">
                    <span class="size-2 rounded-full bg-brand"></span>Vetted pros, booked in minutes
                </span>
                <h1 class="text-[clamp(38px,5vw,60px)] font-extrabold leading-[1.04] tracking-[-0.035em]">Reliable help for every job around your home.</h1>
                <p class="max-w-[540px] text-lg leading-relaxed text-body">Tell us what needs fixing, pay a small deposit, and a verified professional comes to you. You approve the quote before any work begins.</p>

                <form method="GET" action="{{ route('customer.services.index') }}" role="search" class="flex flex-wrap gap-2 sm:flex-nowrap rounded-[18px] border border-line bg-white p-2 shadow-[0_1px_2px_rgba(15,23,42,.04),0_12px_32px_rgba(15,23,42,.08)]">
                    <label class="flex min-h-[54px] min-w-0 flex-[1_1_240px] items-center gap-2.5 rounded-xl bg-canvas px-3.5 text-muted focus-within:outline-2 focus-within:outline-brand">
                        <x-customer.icon name="search" />
                        <input type="text" name="q" aria-label="What do you need help with?" placeholder="What do you need help with?" class="w-full min-w-0 bg-transparent text-[15px] text-ink outline-none">
                    </label>
                    <label class="flex min-h-[54px] min-w-0 flex-[1_1_140px] sm:flex-[0_1_170px] items-center gap-2.5 rounded-xl bg-canvas px-3.5 text-muted focus-within:outline-2 focus-within:outline-brand">
                        <x-customer.icon name="pin" />
                        <input type="text" name="zip" inputmode="numeric" autocomplete="postal-code" aria-label="ZIP code" placeholder="ZIP code" class="w-full min-w-0 bg-transparent text-[15px] text-ink outline-none">
                    </label>
                    <button type="submit" class="btn-cta min-h-[54px] flex-[1_0_auto] px-[26px] sm:flex-none text-base">Find a pro</button>
                </form>

                <div class="flex flex-wrap items-center gap-2 text-sm text-body">
                    <span class="mr-1 font-semibold">Popular:</span>
                    @foreach ($popular as [$label, $slug])
                        <a href="{{ route('customer.services.show', $slug) }}" class="rounded-full border border-line bg-white px-3.5 py-[7px] font-medium text-ink hover:border-line-strong">{{ $label }}</a>
                    @endforeach
                </div>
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

    {{-- Categories --}}
    <section class="wrap pb-6 pt-22">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-col gap-2">
                <h2 class="text-[clamp(28px,3vw,36px)] font-extrabold tracking-[-0.025em]">Browse services</h2>
                <p class="text-base text-body">Pick a category to see what our pros can take care of.</p>
            </div>
            <a href="{{ route('customer.services.index') }}" class="link inline-flex min-h-11 items-center gap-1.5 font-bold">View all services<x-customer.icon name="arrow-right" :size="18" /></a>
        </div>
        <div class="grid grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-4">
            @foreach ($categories as $category)
                <a href="{{ route('customer.services.show', $category['slug']) }}" class="lift flex items-center gap-4 rounded-[18px] border border-line bg-white p-5 text-ink">
                    <span class="grid size-[54px] flex-none place-items-center rounded-[14px] bg-brand-tint text-brand"><x-customer.icon :name="$category['icon']" :size="26" /></span>
                    <span class="flex flex-col gap-[3px]">
                        <span class="text-base font-bold">{{ $category['name'] }}</span>
                        <span class="text-[13px] text-muted">{{ $category['blurb'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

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

    {{-- Seasonal banner --}}
    @if ($banner)
        <section class="wrap">
            <div class="flex flex-wrap items-center gap-8 rounded-[28px] bg-night p-[clamp(28px,5vw,56px)] text-white">
                <div class="flex flex-[1_1_420px] flex-col gap-3.5">
                    <span class="self-start rounded-full bg-white/10 px-3 py-[5px] text-xs font-bold uppercase tracking-[.06em] text-line">{{ $banner['eyebrow'] }}</span>
                    <h2 class="text-[clamp(26px,3vw,36px)] font-extrabold tracking-[-0.025em]">{{ $banner['title'] }}</h2>
                    <p class="max-w-[480px] text-base leading-relaxed text-line-strong">{{ $banner['body'] }}</p>
                    <a href="{{ route('customer.services.show', $banner['category']) }}" class="btn-cta mt-1.5 min-h-[50px] self-start px-6">{{ $banner['cta'] }}<x-customer.icon name="arrow-right" :size="18" /></a>
                </div>
                <div aria-hidden="true" class="mx-auto grid size-[200px] flex-none place-items-center rounded-full border border-white/12 bg-brand/25 text-[#A5B8F3]">
                    <x-customer.icon name="hvac" :size="96" class="[stroke-width:1.2]" />
                </div>
            </div>
        </section>
    @endif

    {{-- Demo videos --}}
    @if (count($videos))
        <section class="wrap pb-6 pt-22">
            <div class="mb-8 flex flex-col gap-2">
                <h2 class="text-[clamp(28px,3vw,36px)] font-extrabold tracking-[-0.025em]">Watch service demos</h2>
                <p class="text-base text-body">See what a visit looks like before you book.</p>
            </div>
            <div class="grid grid-cols-[repeat(auto-fit,minmax(300px,1fr))] gap-5">
                @foreach ($videos as $video)
                    @php
                        $tone = ['blue' => ['bg-sky', 'text-brand'], 'peach' => ['bg-peach', 'text-cta'], 'green' => ['bg-green-100', 'text-green-700']][$video['tone']] ?? ['bg-sky', 'text-brand'];
                    @endphp
                    <a href="{{ $video['url'] }}" class="lift flex flex-col overflow-hidden rounded-[20px] border border-line bg-white text-ink">
                        <span class="relative grid aspect-video place-items-center {{ $tone[0] }}">
                            <span class="grid size-[60px] place-items-center rounded-full bg-white shadow-[0_8px_20px_rgba(15,23,42,.15)] {{ $tone[1] }}"><x-customer.icon name="play" :size="24" /></span>
                            <span class="absolute bottom-3 right-3 rounded-md bg-ink/75 px-2 py-[3px] text-xs font-semibold text-white">{{ $video['duration'] }}</span>
                        </span>
                        <span class="flex flex-col gap-1 px-5 py-[18px]">
                            <span class="text-base font-bold">{{ $video['title'] }}</span>
                            <span class="text-[13px] text-muted">{{ $video['category'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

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

    {{-- App band --}}
    <section class="wrap pb-24">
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
</x-customer.layout>
