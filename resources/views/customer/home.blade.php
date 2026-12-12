<x-customer.layout :title="$search !== '' ? 'Search: '.$search : 'Book trusted home services'" active="home" :customer="$customer" footer>
    @if ($customer)
        {{-- Signed in: greeting and location, as at the top of the app's home tab --}}
        <section class="border-b border-line bg-gradient-to-b from-mist to-white">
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
        <x-customer.home.hero :search="$search" :popular="$popular" />
    @endif

    @if ($results !== null)
        {{-- Search results replace the home sections, as in the app --}}
        <x-customer.search-results :results="$results" :search="$search" :clear-href="route('customer.home')" />
    @else
        <div class="bg-white">
            <x-customer.home.carousel :slides="$slides" />
        </div>
        <x-customer.home.categories :categories="$categories" />

        @unless ($customer)
            <x-customer.home.steps />
        @endunless

        <x-customer.home.common-requests :services="$popular" />

        <div class="bg-white">
            <x-customer.home.videos :videos="$videos" />
        </div>

        @unless ($customer)
            <x-customer.home.details />
            <x-customer.home.platform />
            <x-customer.home.faq />
        @endunless

        <x-customer.home.cta-band />
    @endif
</x-customer.layout>
