@php
    $defaultAddress = collect($addresses)->firstWhere('is_default', true) ?? ($addresses[0] ?? null);
    $state = [
        'urgency' => old('urgency', 'medium'),
        'address' => (string) old('address_id', $defaultAddress['id'] ?? ''),
        'date' => old('preferred_date', $days[0]['value']),
        'slot' => old('time_slot', 'afternoon'),
    ];
    $lookup = [
        'urgencies' => collect($urgencies)->pluck('label', 'value'),
        'addresses' => collect($addresses)->mapWithKeys(fn ($a) => [(string) $a['id'] => [$a['label'], $a['line1'].', '.$a['line2']]]),
        'days' => collect($days)->pluck('label', 'value'),
        'slots' => collect($slots)->mapWithKeys(fn ($s) => [$s['value'] => $s['label'].' · '.$s['range']]),
    ];
    $choice = 'press flex flex-col items-start gap-0.5 rounded-[14px] border-[1.5px] border-line bg-white px-4 py-3.5 text-left has-checked:border-brand has-checked:bg-brand-tint has-focus-visible:outline-2 has-focus-visible:outline-brand';
@endphp
<x-customer.layout :title="'Book '.Str::lower($service['name'])" active="services" :customer="$customer">
    <div class="wrap flex flex-col gap-7 pb-24 pt-9"
         x-data="{ ...@js($state), lookup: @js($lookup), photos: [] }">
        <nav aria-label="Breadcrumb" class="flex flex-wrap gap-2 text-sm text-muted">
            <a href="{{ route('customer.services.index') }}" class="text-body hover:text-ink">Services</a><span aria-hidden="true">/</span>
            <a href="{{ route('customer.services.show', $service['category_slug']) }}" class="text-body hover:text-ink">{{ $service['category'] }}</a><span aria-hidden="true">/</span>
            <span aria-current="page" class="font-semibold text-ink">Book {{ Str::lower($service['name']) }}</span>
        </nav>
        <div class="flex flex-col gap-1.5">
            <h1 class="text-[clamp(30px,3.5vw,40px)] font-extrabold tracking-[-0.03em]">Book a service</h1>
            <p class="text-base text-body">Tell us about the job. It takes about two minutes.</p>
        </div>

        <form id="booking-form" method="POST" action="{{ route('customer.booking.store', $service['slug']) }}" enctype="multipart/form-data" class="flex flex-wrap items-start gap-7">
            @csrf
            <div class="flex min-w-0 flex-[999_1_600px] flex-col gap-5">
                <section class="card flex flex-wrap items-center gap-4 p-6">
                    <span class="grid size-[52px] place-items-center rounded-[14px] bg-brand-tint text-brand"><x-customer.icon :name="$service['icon']" :size="26" /></span>
                    <div class="flex flex-1 flex-col gap-0.5"><span class="text-[13px] font-semibold text-muted">Service</span><span class="text-lg font-bold">{{ $service['category'] }} · {{ $service['name'] }}</span></div>
                    <a href="{{ route('customer.services.show', $service['category_slug']) }}" class="link inline-flex min-h-11 items-center text-sm font-bold">Change</a>
                </section>

                <section class="card flex flex-col gap-[18px] p-7">
                    <h2 class="flex items-center gap-2.5 text-[19px] font-bold"><span class="grid size-7 place-items-center rounded-lg bg-brand text-[13px] text-white">1</span>Describe the problem</h2>
                    <x-customer.field label="Job title" name="title" placeholder="e.g. Leak under the kitchen sink" required maxlength="120" />
                    <x-customer.field label="What's going on?" name="description" type="textarea" placeholder="Describe the problem" hint="Include anything the pro should know: access, pets, parking." required />
                    <fieldset class="flex flex-col gap-2.5">
                        <legend class="mb-2.5 text-sm font-semibold">How urgent is it?</legend>
                        <div class="grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-2.5">
                            @foreach ($urgencies as $urgency)
                                <label class="{{ $choice }}">
                                    <input type="radio" name="urgency" value="{{ $urgency['value'] }}" x-model="urgency" class="sr-only" @checked($state['urgency'] === $urgency['value'])>
                                    <span class="text-[15px] font-bold">{{ $urgency['label'] }}</span>
                                    <span class="text-[13px] text-body">{{ $urgency['hint'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                </section>

                <section class="card flex flex-col gap-[18px] p-7">
                    <h2 class="flex items-center gap-2.5 text-[19px] font-bold"><span class="grid size-7 place-items-center rounded-lg bg-brand text-[13px] text-white">2</span>Add photos <span class="text-sm font-medium text-muted">(optional)</span></h2>
                    <div class="flex flex-wrap gap-3">
                        <template x-for="(photo, index) in photos" :key="photo.url">
                            <div class="relative size-[120px] overflow-hidden rounded-[14px] bg-sky">
                                <img :src="photo.url" alt="" class="size-full object-cover">
                                <button type="button" class="absolute right-1.5 top-1.5 grid size-7 cursor-pointer place-items-center rounded-full bg-ink/70 text-white" :aria-label="'Remove photo ' + (index + 1)"
                                        x-on:click="const dt = new DataTransfer(); [...$refs.photos.files].forEach((f, i) => i !== index && dt.items.add(f)); $refs.photos.files = dt.files; URL.revokeObjectURL(photo.url); photos.splice(index, 1)">
                                    <x-customer.icon name="x" :size="14" />
                                </button>
                            </div>
                        </template>
                        <label x-show="photos.length < 5" class="relative flex size-[120px] cursor-pointer flex-col items-center justify-center gap-1.5 rounded-[14px] border-[1.5px] border-dashed border-subtle text-center text-[13px] font-semibold text-body hover:border-brand hover:text-brand-dark has-focus-visible:outline-2 has-focus-visible:outline-brand">
                            <x-customer.icon name="upload" :size="24" />Upload
                            <input x-ref="photos" type="file" name="photos[]" accept="image/jpeg,image/png" multiple class="sr-only"
                                   x-on:change="photos.forEach(p => URL.revokeObjectURL(p.url)); photos = [...$event.target.files].slice(0, 5).map(f => ({ url: URL.createObjectURL(f) }))">
                        </label>
                    </div>
                    <span class="text-[13px] text-muted">JPG or PNG, up to 5 photos. Clear photos help your pro bring the right parts.</span>
                    @error('photos.*')<span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>@enderror
                </section>

                <section class="card flex flex-col gap-[18px] p-7">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="flex items-center gap-2.5 text-[19px] font-bold"><span class="grid size-7 place-items-center rounded-lg bg-brand text-[13px] text-white">3</span>Service address</h2>
                        <a href="{{ route('customer.addresses.index') }}" class="link inline-flex min-h-11 items-center gap-1.5 text-sm font-bold"><x-customer.icon name="plus" :size="16" />Add new address</a>
                    </div>
                    <fieldset>
                        <legend class="sr-only">Service address</legend>
                        <div class="grid grid-cols-[repeat(auto-fit,minmax(240px,1fr))] gap-3">
                            @foreach ($addresses as $address)
                                <label class="press group flex items-start gap-3 rounded-[14px] border-[1.5px] border-line bg-white p-4 has-checked:border-brand has-checked:bg-brand-tint has-focus-visible:outline-2 has-focus-visible:outline-brand">
                                    <input type="radio" name="address_id" value="{{ $address['id'] }}" x-model="address" class="peer sr-only" @checked($state['address'] === (string) $address['id'])>
                                    <span class="mt-0.5 grid size-5 flex-none place-items-center rounded-full border-2 border-subtle group-has-checked:border-brand"><span class="size-2.5 rounded-full group-has-checked:bg-brand"></span></span>
                                    <span class="flex flex-col gap-[3px]"><span class="text-[15px] font-bold">{{ $address['label'] }}</span><span class="text-sm leading-normal text-body">{{ $address['line1'] }}, {{ $address['line2'] }}</span></span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    @error('address_id')<span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>@enderror
                </section>

                <section class="card flex flex-col gap-[18px] p-7">
                    <h2 class="flex items-center gap-2.5 text-[19px] font-bold"><span class="grid size-7 place-items-center rounded-lg bg-brand text-[13px] text-white">4</span>When should we come?</h2>
                    <fieldset>
                        <legend class="sr-only">Date</legend>
                        <div class="grid grid-cols-[repeat(auto-fill,minmax(84px,1fr))] gap-2.5">
                            @foreach ($days as $day)
                                <label class="press flex flex-col items-center gap-0.5 rounded-[14px] border-[1.5px] border-line bg-white px-1.5 py-3 has-checked:border-brand has-checked:bg-brand has-checked:text-white has-focus-visible:outline-2 has-focus-visible:outline-brand">
                                    <input type="radio" name="preferred_date" value="{{ $day['value'] }}" x-model="date" class="sr-only" @checked($state['date'] === $day['value'])>
                                    <span class="text-xs font-semibold">{{ $day['dow'] }}</span>
                                    <span class="text-[22px] font-extrabold">{{ $day['day'] }}</span>
                                    <span class="text-xs">{{ $day['month'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <fieldset>
                        <legend class="sr-only">Time window</legend>
                        <div class="grid grid-cols-[repeat(auto-fit,minmax(160px,1fr))] gap-2.5">
                            @foreach ($slots as $slot)
                                <label class="{{ $choice }}">
                                    <input type="radio" name="time_slot" value="{{ $slot['value'] }}" x-model="slot" class="sr-only" @checked($state['slot'] === $slot['value'])>
                                    <span class="text-[15px] font-bold">{{ $slot['label'] }}</span>
                                    <span class="text-[13px] text-body">{{ $slot['range'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                </section>
            </div>

            <aside class="flex min-w-0 flex-[1_1_320px] flex-col gap-4 lg:sticky lg:top-6">
                <div class="card flex flex-col gap-[18px] p-6 shadow-[0_12px_32px_rgba(15,23,42,.06)]">
                    <h2 class="text-lg font-bold">Booking summary</h2>
                    <div class="flex flex-col gap-3.5 text-sm">
                        <div class="flex items-start gap-3"><x-customer.icon :name="$service['icon']" :size="18" class="mt-px text-muted" /><span><strong>{{ $service['name'] }}</strong><br><span class="text-body">{{ $service['category'] }} · <span x-text="lookup.urgencies[urgency]"></span></span></span></div>
                        <div class="flex items-start gap-3"><x-customer.icon name="pin" :size="18" class="mt-px text-muted" /><span><strong x-text="lookup.addresses[address]?.[0] ?? 'Choose an address'"></strong><br><span class="text-body" x-text="lookup.addresses[address]?.[1]"></span></span></div>
                        <div class="flex items-start gap-3"><x-customer.icon name="calendar" :size="18" class="mt-px text-muted" /><span><strong x-text="lookup.days[date]"></strong><br><span class="text-body" x-text="lookup.slots[slot]"></span></span></div>
                    </div>
                    <div class="h-px bg-line"></div>
                    <div class="flex flex-col gap-2">
                        <div class="flex items-baseline justify-between"><span class="font-bold">Deposit due now</span><span class="text-2xl font-extrabold">{{ $service['deposit'] }}</span></div>
                        <p class="text-[13px] leading-[1.55] text-body">The rest is billed after the job, based on the quote you approve. Your deposit is credited to it.</p>
                    </div>
                    <button type="submit" form="booking-form" class="btn-cta min-h-[54px] rounded-[14px] text-base">Continue to payment<x-customer.icon name="arrow-right" :size="18" /></button>
                    <p class="text-center text-xs leading-normal text-muted">Free cancellation until a pro is assigned.</p>
                </div>
                <div class="flex items-start gap-3 rounded-2xl bg-brand-tint p-[18px]">
                    <x-customer.icon name="shield-check" class="text-brand-dark" />
                    <span class="text-[13px] leading-[1.55] text-brand-deep">No work starts until you approve your pro's quote.</span>
                </div>
            </aside>
        </form>
    </div>
</x-customer.layout>
