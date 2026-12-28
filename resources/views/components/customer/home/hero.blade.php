@props(['search' => '', 'popular' => []])
{{-- Guest hero: headline, service search card, popular services and a placeholder illustration. --}}
<section class="overflow-x-clip bg-gradient-to-b from-mist to-white">
    <div class="wrap flex flex-col gap-12 pb-12 pt-12 lg:pt-16">
        <div class="grid items-center gap-12 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            <div class="flex min-w-0 flex-col gap-6">
                <span class="inline-flex items-center gap-2 self-start rounded-full bg-emerald-50 px-3.5 py-1.5 text-xs font-bold uppercase tracking-[.08em] text-emerald-700">
                    <span class="size-2 rounded-full bg-emerald-500"></span>Home services, simplified
                </span>
                <h1 class="text-[clamp(38px,5.2vw,60px)] font-extrabold leading-[1.04] tracking-[-0.04em]">
                    Great help for your home. <span class="text-cta">Just a few clicks away.</span>
                </h1>
                <p class="max-w-[520px] text-lg leading-relaxed text-body">From a leaking tap to a full home refresh, find the service you need and take care of it with confidence.</p>

                <form method="GET" action="{{ route('customer.home') }}" role="search"
                      x-data="serviceSearch({{ Js::from(route('customer.search.suggestions')) }}, {{ Js::from($search) }})" @click.outside="open = false" @focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) open = false"
                      class="flex w-full max-w-[480px] flex-col gap-3 rounded-[20px] border border-line bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,.04),0_18px_40px_rgba(37,99,235,.10)]">
                    <label for="hero-search" class="text-sm font-bold">What do you need help with?</label>
                    <div class="relative">
                    <span class="flex min-h-[52px] items-center gap-2.5 rounded-xl border border-line-strong px-3.5 text-muted focus-within:outline-2 focus-within:outline-cta">
                        <x-customer.icon name="search" :size="18" />
                        <input id="hero-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Choose a service, e.g. plumbing"
                               x-model="query" @input="onInput()" @focus="reopen()" @keydown="onKeydown($event)"
                               autocomplete="off" role="combobox" aria-autocomplete="list" aria-controls="service-suggestions" aria-expanded="false"
                               x-bind:aria-expanded="open" x-bind:aria-activedescendant="active >= 0 ? 'service-suggestion-' + active : null"
                               class="w-full min-w-0 bg-transparent text-[15px] text-ink outline-none">
                    </span>
                    <x-customer.search-suggestions />
                    </div>
                    <button type="submit" class="btn-cta mt-1 min-h-[52px] text-base">Find a professional<x-customer.icon name="arrow-right" :size="18" /></button>
                </form>

                @if ($popular)
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <span class="mr-1 text-muted">Popular right now</span>
                        @foreach ($popular as $service)
                            <a href="{{ $service['href'] }}" class="inline-flex min-h-9 items-center rounded-full border border-line bg-white px-3.5 font-semibold text-ink hover:border-cta hover:text-cta">{{ $service['label'] }}</a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Placeholder illustration until the designer's artwork is available --}}
            <div aria-hidden="true" class="relative mx-auto w-full max-w-[540px] px-4 py-8 sm:px-8">
                <div class="relative aspect-[5/4] overflow-hidden rounded-[32px] border-[6px] border-white bg-gradient-to-br from-sky to-mist shadow-[0_30px_60px_rgba(37,99,235,.18)]">
                    <div class="absolute left-[10%] top-[14%] grid h-[38%] w-[24%] grid-cols-2 gap-1.5 rounded-lg border-[6px] border-white bg-blue-200/70">
                        <span class="bg-white/40"></span><span class="bg-white/40"></span><span class="bg-white/40"></span><span class="bg-white/40"></span>
                    </div>
                    <div class="absolute left-[42%] top-[18%] flex w-[26%] flex-col gap-2">
                        <span class="h-2 rounded-full bg-white"></span><span class="h-2 w-3/4 rounded-full bg-white/70"></span>
                    </div>
                    <div class="absolute bottom-[14%] left-[10%] h-[18%] w-[52%] rounded-xl bg-white shadow-[0_10px_20px_rgba(15,23,42,.08)]"></div>
                    <div class="absolute bottom-[30%] left-[28%] h-[16%] w-[4%] rounded-t-full border-[6px] border-b-0 border-slate-400"></div>
                    <div class="absolute bottom-[12%] right-[10%] grid size-[34%] place-items-center rounded-full bg-cta text-white shadow-[0_20px_40px_rgba(37,99,235,.35)]">
                        <x-customer.icon name="handyman" :size="72" class="[stroke-width:1.6]" />
                    </div>
                    <span class="absolute right-[38%] top-[34%] text-3xl text-amber-400">✦</span>
                </div>
                <div class="absolute right-0 top-2 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-[0_14px_30px_rgba(15,23,42,.12)]">
                    <span class="grid size-8 place-items-center rounded-full bg-emerald-50 text-emerald-600"><x-customer.icon name="check" :size="16" class="[stroke-width:2.6]" /></span>
                    <span class="flex flex-col"><span class="text-sm font-bold">Stay in control</span><span class="text-xs text-muted">Approve quotes before work</span></span>
                </div>
                <div class="absolute bottom-2 left-0 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-[0_14px_30px_rgba(15,23,42,.12)]">
                    <span class="grid size-8 place-items-center rounded-full bg-amber-50 text-amber-600"><x-customer.icon name="calendar" :size="16" /></span>
                    <span class="flex flex-col"><span class="text-sm font-bold">Updates in one place</span><span class="text-xs text-muted">From booking to completion</span></span>
                </div>
            </div>
        </div>

        <ul class="flex flex-wrap gap-x-8 gap-y-3 border-t border-line pt-6 text-sm font-semibold text-body">
            @foreach (['Clear booking steps', 'Review quotes first', 'Manage it all in one place'] as $point)
                <li class="flex items-center gap-2"><x-customer.icon name="check" :size="16" class="text-emerald-600 [stroke-width:2.6]" />{{ $point }}</li>
            @endforeach
        </ul>
    </div>
</section>
