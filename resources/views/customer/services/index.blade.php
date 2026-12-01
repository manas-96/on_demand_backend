<x-customer.layout title="All services" active="services" :customer="$customer" footer>
    <section class="border-b border-line bg-white">
        <div class="wrap flex flex-col gap-6 pb-8 pt-12">
            <nav aria-label="Breadcrumb" class="flex gap-2 text-sm text-muted">
                <a href="{{ route('customer.home') }}" class="text-body hover:text-ink">Home</a><span aria-hidden="true">/</span><span aria-current="page" class="font-semibold text-ink">Services</span>
            </nav>
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="flex max-w-[620px] flex-col gap-2">
                    <h1 class="text-[clamp(32px,4vw,44px)] font-extrabold tracking-[-0.03em]">All services</h1>
                    <p class="text-[17px] leading-relaxed text-body">{{ $total }} categories of home services. Choose one to see the jobs our pros handle and the booking deposit.</p>
                </div>
                <form method="GET" action="{{ route('customer.services.index') }}" role="search" class="flex-[0_1_380px]">
                    <label class="flex min-h-[52px] items-center gap-2.5 rounded-[14px] border border-line-strong bg-white px-4 text-muted focus-within:outline-2 focus-within:outline-brand">
                        <x-customer.icon name="search" />
                        <input type="search" name="q" value="{{ request('q') }}" aria-label="Search services" placeholder="Search services, e.g. leaking tap" class="w-full min-w-0 bg-transparent text-[15px] text-ink outline-none">
                    </label>
                </form>
            </div>
            <nav aria-label="Filter categories" class="flex flex-wrap gap-2">
                @foreach ($groups as $key => $label)
                    <a href="{{ route('customer.services.index', $key === 'all' ? [] : ['group' => $key]) }}" @if ($group === $key) aria-current="true" @endif
                       @class([
                           'press inline-flex min-h-10 items-center rounded-full border px-4 text-sm font-semibold',
                           'border-brand bg-brand text-white' => $group === $key,
                           'border-line-strong bg-white text-slate-700 hover:border-brand' => $group !== $key,
                       ])>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </section>

    <section class="wrap pb-24 pt-10">
        <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,320px),1fr))] gap-5">
            @forelse ($categories as $category)
                <a href="{{ route('customer.services.show', $category['slug']) }}" class="lift card flex flex-col gap-[18px] p-6 text-ink">
                    <div class="flex items-center gap-3.5">
                        <span class="grid size-[54px] flex-none place-items-center rounded-[14px] bg-brand-tint text-brand"><x-customer.icon :name="$category['icon']" :size="26" /></span>
                        <div class="flex flex-1 flex-col gap-0.5">
                            <span class="text-lg font-bold">{{ $category['name'] }}</span>
                            <span class="text-[13px] text-muted">{{ $category['services_count'] }} services · deposit from {{ $category['deposit_from'] }}</span>
                        </div>
                        <x-customer.icon name="chevron-right" class="text-subtle" />
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($category['tags'] as $tag)
                            <span class="rounded-lg bg-hairline px-2.5 py-[5px] text-[13px] text-slate-700">{{ $tag }}</span>
                        @endforeach
                    </div>
                </a>
            @empty
                <p class="col-span-full rounded-[20px] border border-dashed border-line-strong bg-white p-10 text-center text-body">No services match that filter yet.</p>
            @endforelse
        </div>

        <div class="mt-10 flex flex-wrap items-center justify-between gap-5 rounded-[20px] bg-brand-tint px-8 py-7">
            <div class="flex flex-col gap-1">
                <span class="text-lg font-bold">Can't find what you need?</span>
                <span class="text-[15px] text-body">Describe the job and our team will route it to the right pro.</span>
            </div>
            <a href="{{ route('customer.support.index') }}" class="btn-brand-outline min-h-12 px-[22px]">Contact support</a>
        </div>
    </section>
</x-customer.layout>
