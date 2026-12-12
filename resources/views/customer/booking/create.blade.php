@php
    $defaultAddress = collect($addresses)->firstWhere('is_default', true) ?? ($addresses[0] ?? null);
    $today = $days[0]['value'];
    $firstOpenWindow = collect($windows)->pluck('value')->first(fn ($value) => ! in_array($value, $passedWindowsToday, true));
    $state = [
        'priority' => old('priority', 'normal'),
        'date' => old('preferred_date', $firstOpenWindow ? $today : $days[1]['value']),
        'slot' => old('time_window', $firstOpenWindow ?? 'morning'),
        'today' => $today,
        'passed' => $passedWindowsToday,
    ];
    $lookup = [
        'priorities' => collect($priorities)->pluck('label', 'value'),
        'days' => collect($days)->pluck('label', 'value'),
        'windows' => collect($windows)->mapWithKeys(fn ($w) => [$w['value'] => $w['label'].' · '.$w['range']]),
    ];
    $choice = 'press flex flex-col items-start gap-0.5 rounded-[14px] border-[1.5px] border-line bg-white px-4 py-3.5 text-left has-checked:border-brand has-checked:bg-brand-tint has-focus-visible:outline-2 has-focus-visible:outline-brand';
    $stepTitle = 'flex items-center gap-2.5 text-[19px] font-bold';
    $stepNumber = 'grid size-7 place-items-center rounded-lg bg-brand text-[13px] text-white';
    $error = 'text-[13px] font-semibold text-red-700';
@endphp
<x-customer.layout :title="'Book '.Str::lower($service['name'])" active="services" :customer="$customer">
    <div class="wrap flex flex-col gap-7 pb-24 pt-9"
         x-data="bookingAddresses(@js([
             'addresses' => $addresses,
             'selected' => old('address_id', $defaultAddress['id'] ?? null),
             'storeUrl' => $customer ? route('customer.addresses.store') : null,
             'providersUrl' => $customer ? route('customer.booking.providers', $service['slug']) : null,
             'requestType' => old('request_type', 'broadcast'),
             'targetProvider' => old('target_provider_id'),
         ]))">
        <nav aria-label="Breadcrumb" class="flex flex-wrap gap-2 text-sm text-muted">
            <a href="{{ route('customer.services.index') }}" class="text-body hover:text-ink">Services</a><span aria-hidden="true">/</span>
            <a href="{{ route('customer.services.show', $service['category_slug']) }}" class="text-body hover:text-ink">{{ $service['parent'] }}</a><span aria-hidden="true">/</span>
            <span aria-current="page" class="font-semibold text-ink">{{ $service['name'] }}</span>
        </nav>
        <div class="flex flex-col gap-1.5">
            <h1 class="text-[clamp(30px,3.5vw,40px)] font-extrabold tracking-[-0.03em]">Book a service</h1>
            <p class="text-base text-body">Tell us about the job. It takes about two minutes.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="flex flex-col gap-1.5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <span class="font-semibold">Please fix the following. If you added photos, add them again.</span>
                <ul class="list-disc pl-5">
                    @foreach (array_unique($errors->all()) as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="booking-form" method="POST" action="{{ route('customer.booking.store', $service['slug']) }}" enctype="multipart/form-data"
              class="flex flex-wrap items-start gap-7" x-data="{ ...@js($state), lookup: @js($lookup), photos: [] }">
            @csrf
            <input type="hidden" name="timezone" x-init="$el.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''">

            <div class="flex min-w-0 flex-[999_1_600px] flex-col gap-5">
                <section class="card flex flex-wrap items-center gap-4 p-6">
                    <span class="grid size-[52px] place-items-center rounded-[14px] bg-brand-tint text-brand"><x-customer.icon :name="$service['icon']" :size="26" /></span>
                    <div class="flex min-w-0 flex-1 flex-col gap-0.5"><span class="text-[13px] font-semibold text-muted">{{ $service['parent'] }}</span><span class="text-lg font-bold">{{ $service['name'] }}</span></div>
                    <a href="{{ route('customer.services.show', $service['category_slug']) }}" class="link inline-flex min-h-11 items-center text-sm font-bold">Change</a>
                </section>

                {{-- 1. Problem --}}
                <section class="card flex flex-col gap-[18px] p-7">
                    <h2 class="{{ $stepTitle }}"><span class="{{ $stepNumber }}">1</span>Describe the problem</h2>
                    <x-customer.field label="What's going on?" name="description" type="textarea" maxlength="2000" placeholder="e.g. The kitchen sink has been leaking under the cabinet since yesterday."
                                      hint="Include anything the pro should know: access, pets, parking." required />
                    <fieldset class="flex flex-col gap-2.5">
                        <legend class="mb-2.5 text-sm font-semibold">How urgent is it?</legend>
                        <div class="grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-2.5">
                            @foreach ($priorities as $priority)
                                <label class="{{ $choice }}">
                                    <input type="radio" name="priority" value="{{ $priority['value'] }}" x-model="priority" class="sr-only" @checked($state['priority'] === $priority['value'])>
                                    <span class="text-[15px] font-bold">{{ $priority['label'] }}</span>
                                    <span class="text-[13px] text-body">{{ $priority['hint'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('priority')<span class="{{ $error }}">{{ $message }}</span>@enderror
                    </fieldset>
                </section>

                {{-- 2. Photos --}}
                <section class="card flex flex-col gap-[18px] p-7">
                    <h2 class="{{ $stepTitle }}"><span class="{{ $stepNumber }}">2</span>Add photos <span class="text-sm font-medium text-muted">(optional)</span></h2>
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
                        <label x-show="photos.length < {{ $maxPhotos }}" class="relative flex size-[120px] cursor-pointer flex-col items-center justify-center gap-1.5 rounded-[14px] border-[1.5px] border-dashed border-subtle text-center text-[13px] font-semibold text-body hover:border-brand hover:text-brand-dark has-focus-visible:outline-2 has-focus-visible:outline-brand">
                            <x-customer.icon name="upload" :size="24" />Upload
                            <input x-ref="photos" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only"
                                   x-on:change="photos.forEach(p => URL.revokeObjectURL(p.url)); const dt = new DataTransfer(); [...$event.target.files].slice(0, {{ $maxPhotos }}).forEach(f => dt.items.add(f)); $event.target.files = dt.files; photos = [...dt.files].map(f => ({ url: URL.createObjectURL(f) }))">
                        </label>
                    </div>
                    <span class="text-[13px] text-muted">JPG, PNG or WebP, up to {{ $maxPhotos }} photos of 5 MB each. Clear photos help your pro bring the right parts.</span>
                    @error('photos')<span class="{{ $error }}">{{ $message }}</span>@enderror
                    @error('photos.*')<span class="{{ $error }}">{{ $message }}</span>@enderror
                </section>

                {{-- 3. Address --}}
                <section class="card flex flex-col gap-[18px] p-7">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="{{ $stepTitle }}"><span class="{{ $stepNumber }}">3</span>Service address</h2>
                        @if ($customer)
                            <button type="button" x-on:click="openDialog()" class="link inline-flex min-h-11 cursor-pointer items-center gap-1.5 text-sm font-bold"><x-customer.icon name="plus" :size="16" />Add new address</button>
                        @endif
                    </div>
                    @if ($customer)
                        <fieldset>
                            <legend class="sr-only">Service address</legend>
                            <div class="grid grid-cols-[repeat(auto-fit,minmax(240px,1fr))] gap-3">
                                <template x-for="address in addresses" :key="address.id">
                                    <label class="press group flex cursor-pointer items-start gap-3 rounded-[14px] border-[1.5px] border-line bg-white p-4 has-checked:border-brand has-checked:bg-brand-tint has-focus-visible:outline-2 has-focus-visible:outline-brand">
                                        <input type="radio" name="address_id" x-bind:value="address.id" x-model="selected" class="peer sr-only">
                                        <span class="mt-0.5 grid size-5 flex-none place-items-center rounded-full border-2 border-subtle group-has-checked:border-brand"><span class="size-2.5 rounded-full group-has-checked:bg-brand"></span></span>
                                        <span class="flex min-w-0 flex-col gap-[3px]">
                                            <span class="flex items-center gap-2 text-[15px] font-bold"><span x-text="address.label"></span><span x-show="address.is_default" class="rounded-full bg-brand px-2 py-0.5 text-[11px] font-bold text-white">Default</span></span>
                                            <span class="text-sm leading-normal text-body" x-text="address.line1"></span>
                                            <span x-show="address.line2" class="text-[13px] text-muted" x-text="address.line2"></span>
                                        </span>
                                    </label>
                                </template>
                            </div>
                            <div x-show="!addresses.length" @if ($addresses) x-cloak @endif class="flex flex-col items-start gap-3 rounded-[14px] border border-dashed border-line-strong bg-canvas p-5">
                                <span class="text-sm text-body">You haven't saved an address yet. Add where the pro should come.</span>
                                <button type="button" x-on:click="openDialog()" class="btn-brand-outline min-h-11 px-4 text-sm"><x-customer.icon name="plus" :size="16" />Add an address</button>
                            </div>
                        </fieldset>
                    @else
                        <p class="flex items-start gap-3 rounded-[14px] bg-canvas p-4 text-sm leading-normal text-body">
                            <x-customer.icon name="pin" :size="18" class="mt-px flex-none text-muted" />
                            You'll choose or add your address after you log in. We'll keep everything you've entered here.
                        </p>
                    @endif
                    @error('address_id')<span class="{{ $error }}">{{ $message }}</span>@enderror

                    {{-- On-site contact: the booker still approves and pays; the pro calls this person on the day. --}}
                    <fieldset class="flex flex-col gap-3 border-t border-line pt-[18px]" x-data="{ forOther: @js(old('is_for_other') ? '1' : '0') }">
                        <legend class="mb-2.5 text-sm font-semibold">Who will be there?</legend>
                        <div class="flex flex-wrap gap-2">
                            <label class="press inline-flex min-h-[42px] cursor-pointer items-center rounded-full border border-line-strong bg-white px-[18px] text-sm font-semibold text-slate-700 has-checked:border-brand has-checked:bg-brand-tint has-checked:text-brand-dark has-focus-visible:outline-2 has-focus-visible:outline-brand">
                                <input type="radio" name="is_for_other" value="0" x-model="forOther" class="sr-only" @checked(! old('is_for_other'))>Me
                            </label>
                            <label class="press inline-flex min-h-[42px] cursor-pointer items-center rounded-full border border-line-strong bg-white px-[18px] text-sm font-semibold text-slate-700 has-checked:border-brand has-checked:bg-brand-tint has-checked:text-brand-dark has-focus-visible:outline-2 has-focus-visible:outline-brand">
                                <input type="radio" name="is_for_other" value="1" x-model="forOther" class="sr-only" @checked(old('is_for_other'))>Someone else
                            </label>
                        </div>
                        <div x-show="forOther === '1'" @unless (old('is_for_other')) x-cloak @endunless class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <x-customer.field label="Their name" name="contact_name" maxlength="120" autocomplete="off" x-bind:disabled="forOther !== '1'" />
                            <x-customer.field label="Their phone" name="contact_phone" type="tel" maxlength="20" autocomplete="off" x-bind:disabled="forOther !== '1'"
                                              hint="The pro calls this number on the day. You still approve quotes and pay." />
                        </div>
                    </fieldset>
                </section>

                {{-- 4. Who does the job: every nearby pro (broadcast) or one chosen pro (direct) --}}
                <section class="card flex flex-col gap-[18px] p-7">
                    <h2 class="{{ $stepTitle }}"><span class="{{ $stepNumber }}">4</span>Who should do the job?</h2>
                    @if ($customer)
                        <input type="hidden" name="request_type" x-bind:value="requestType" value="{{ old('request_type', 'broadcast') }}">
                        <p x-show="!selected" @if ($addresses) x-cloak @endif class="rounded-[14px] bg-canvas p-4 text-sm text-body">Choose an address above to see the pros near you.</p>

                        <div x-show="selected" @unless ($addresses) x-cloak @endunless class="flex flex-col gap-4">
                            <div class="grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-2.5" role="radiogroup" aria-label="How to send your request">
                                <button type="button" role="radio" x-bind:aria-checked="requestType === 'broadcast'" x-on:click="requestType = 'broadcast'; targetProvider = ''"
                                        class="press flex cursor-pointer flex-col items-start gap-1 rounded-[14px] border-[1.5px] bg-white px-4 py-3.5 text-left"
                                        x-bind:class="requestType === 'broadcast' ? 'border-brand bg-brand-tint' : 'border-line'">
                                    <span class="flex items-center gap-2 text-[15px] font-bold">Any available pro <span class="rounded-full bg-green-100 px-2 py-0.5 text-[11px] font-bold text-green-800">Fastest</span></span>
                                    <span class="text-[13px] leading-normal text-body">We send your request to the pros near you. The first to accept gets the job.</span>
                                </button>
                                <button type="button" role="radio" x-bind:aria-checked="requestType === 'direct'" x-on:click="requestType = 'direct'; if (!targetProvider && providers.length) targetProvider = String(providers[0].id)" x-bind:disabled="!providers.length"
                                        class="press flex cursor-pointer flex-col items-start gap-1 rounded-[14px] border-[1.5px] bg-white px-4 py-3.5 text-left disabled:cursor-not-allowed disabled:opacity-50"
                                        x-bind:class="requestType === 'direct' ? 'border-brand bg-brand-tint' : 'border-line'">
                                    <span class="text-[15px] font-bold">Choose a pro</span>
                                    <span class="text-[13px] leading-normal text-body">Pick one pro from the list. Only they get your request.</span>
                                </button>
                            </div>

                            <div class="flex flex-col gap-2.5">
                                <div class="flex items-center justify-between gap-3">
                                    <h3 class="text-sm font-semibold">Pros near this address</h3>
                                    <span x-show="!providersLoading && providers.length" x-cloak class="text-[13px] text-muted" x-text="providers.length + (providers.length === 1 ? ' pro' : ' pros') + ' available'"></span>
                                </div>
                                <div x-show="providersLoading" x-cloak class="flex flex-col gap-2" aria-live="polite">
                                    <span class="sr-only">Loading nearby pros…</span>
                                    @foreach (range(1, 2) as $placeholder)
                                        <div class="h-[74px] animate-pulse rounded-[14px] bg-hairline"></div>
                                    @endforeach
                                </div>
                                <p x-show="!providersLoading && providersError" x-cloak x-text="providersError" class="rounded-[14px] bg-amber-50 p-4 text-sm text-amber-900"></p>
                                <p x-show="!providersLoading && !providersError && !providers.length" x-cloak class="flex items-start gap-2.5 rounded-[14px] bg-amber-50 p-4 text-sm leading-normal text-amber-900">
                                    <x-customer.icon name="help" :size="18" class="mt-px flex-none" />
                                    No pros cover this address for {{ Str::lower($service['name']) }} yet. You can still send your request, and we'll let you know when a pro accepts it.
                                </p>
                                <div x-show="!providersLoading && providers.length" x-cloak class="flex flex-col gap-2" role="radiogroup" aria-label="Pros near this address">
                                    <template x-for="provider in providers" :key="provider.id">
                                        <label class="press group flex cursor-pointer items-center gap-3.5 rounded-[14px] border-[1.5px] bg-white p-3.5"
                                               x-bind:class="requestType === 'direct' && targetProvider === String(provider.id) ? 'border-brand bg-brand-tint' : 'border-line'">
                                            <input type="radio" name="target_provider_id" x-bind:value="provider.id" x-model="targetProvider" x-on:change="choosePro(provider)" class="sr-only">
                                            <span class="grid size-11 flex-none place-items-center rounded-full bg-peach text-sm font-extrabold text-peach-ink" x-text="provider.initials"></span>
                                            <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                                                <span class="flex min-w-0 items-center gap-2"><span class="truncate font-bold" x-text="provider.name"></span><span x-show="provider.is_independent" class="flex-none rounded-full bg-brand-tint px-2 py-px text-[11px] font-bold text-brand-dark">Independent pro</span></span>
                                                <span class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[13px] text-body">
                                                    <span class="inline-flex items-center gap-1"><x-customer.icon name="pin" :size="14" class="text-muted" /><span x-text="provider.distance"></span></span>
                                                    <span class="inline-flex items-center gap-1" x-show="provider.rating"><x-customer.icon name="star" :size="14" class="text-accent" /><strong class="text-ink" x-text="provider.rating"></strong><span x-text="'(' + provider.reviews + ')'"></span></span>
                                                    <span x-show="!provider.rating" class="rounded-full bg-hairline px-2 py-px text-[12px] font-semibold text-slate-700">New on Grab A Hand</span>
                                                    <span x-show="provider.jobs_done" x-text="provider.jobs_done + (provider.jobs_done === 1 ? ' job done' : ' jobs done')"></span>
                                                </span>
                                            </span>
                                            <span class="grid size-5 flex-none place-items-center rounded-full border-2"
                                                  x-bind:class="requestType === 'direct' && targetProvider === String(provider.id) ? 'border-brand' : 'border-subtle'">
                                                <span class="size-2.5 rounded-full" x-bind:class="requestType === 'direct' && targetProvider === String(provider.id) ? 'bg-brand' : ''"></span>
                                            </span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                    @else
                        <input type="hidden" name="request_type" value="broadcast">
                        <p class="flex items-start gap-3 rounded-[14px] bg-canvas p-4 text-sm leading-normal text-body">
                            <x-customer.icon name="user" :size="18" class="mt-px flex-none text-muted" />
                            Once you've logged in and chosen your address, you'll see the pros near you. Send your request to all of them, or pick one.
                        </p>
                    @endif
                    @error('request_type')<span class="{{ $error }}">{{ $message }}</span>@enderror
                    @error('target_provider_id')<span class="{{ $error }}">{{ $message }}</span>@enderror
                </section>

                {{-- 5. Schedule --}}
                <section class="card flex flex-col gap-[18px] p-7">
                    <h2 class="{{ $stepTitle }}"><span class="{{ $stepNumber }}">5</span>When should we come?</h2>
                    <fieldset>
                        <legend class="sr-only">Date</legend>
                        <div class="grid grid-cols-[repeat(auto-fill,minmax(84px,1fr))] gap-2.5">
                            @foreach ($days as $day)
                                <label class="press flex cursor-pointer flex-col items-center gap-0.5 rounded-[14px] border-[1.5px] border-line bg-white px-1.5 py-3 has-checked:border-brand has-checked:bg-brand has-checked:text-white has-focus-visible:outline-2 has-focus-visible:outline-brand">
                                    <input type="radio" name="preferred_date" value="{{ $day['value'] }}" x-model="date" x-on:change="if (date === today && passed.includes(slot)) slot = @js($firstOpenWindow)" class="sr-only" @checked($state['date'] === $day['value'])
                                           @if ($loop->first && ! $firstOpenWindow) disabled @endif>
                                    <span class="text-xs font-semibold">{{ $day['dow'] }}</span>
                                    <span class="text-[22px] font-extrabold">{{ $day['day'] }}</span>
                                    <span class="text-xs">{{ $day['month'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('preferred_date')<span class="{{ $error }}">{{ $message }}</span>@enderror
                    </fieldset>
                    <fieldset>
                        <legend class="mb-2.5 text-sm font-semibold">Arrival window</legend>
                        <div class="grid grid-cols-[repeat(auto-fit,minmax(160px,1fr))] gap-2.5">
                            @foreach ($windows as $window)
                                <label class="{{ $choice }} has-disabled:cursor-not-allowed has-disabled:opacity-50">
                                    <input type="radio" name="time_window" value="{{ $window['value'] }}" x-model="slot" class="sr-only" @checked($state['slot'] === $window['value'])
                                           x-bind:disabled="date === today && passed.includes(@js($window['value']))">
                                    <span class="text-[15px] font-bold">{{ $window['label'] }}</span>
                                    <span class="text-[13px] text-body">{{ $window['range'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('time_window')<span class="{{ $error }}">{{ $message }}</span>@enderror
                    </fieldset>
                </section>
            </div>

            <aside class="flex min-w-0 flex-[1_1_320px] flex-col gap-4 lg:sticky lg:top-6">
                <div class="card flex flex-col gap-[18px] p-6 shadow-[0_12px_32px_rgba(15,23,42,.06)]">
                    <h2 class="text-lg font-bold">Booking summary</h2>
                    <div class="flex flex-col gap-3.5 text-sm">
                        <div class="flex items-start gap-3"><x-customer.icon :name="$service['icon']" :size="18" class="mt-px flex-none text-muted" /><span><strong>{{ $service['name'] }}</strong><br><span class="text-body"><span x-text="lookup.priorities[priority]"></span> · {{ $service['parent'] }}</span></span></div>
                        <div class="flex items-start gap-3"><x-customer.icon name="pin" :size="18" class="mt-px flex-none text-muted" /><span><strong x-text="current?.label ?? 'Choose an address'">Choose an address</strong><br><span class="text-body" x-text="current?.line1"></span></span></div>
                        <div class="flex items-start gap-3"><x-customer.icon name="calendar" :size="18" class="mt-px flex-none text-muted" /><span><strong x-text="lookup.days[date]"></strong><br><span class="text-body" x-text="lookup.windows[slot]"></span></span></div>
                        <div class="flex items-start gap-3"><x-customer.icon name="user" :size="18" class="mt-px flex-none text-muted" /><span>
                            <strong x-text="requestType === 'direct' && chosenProvider ? chosenProvider.name : 'Any available pro'">Any available pro</strong><br>
                            <span class="text-body" x-text="requestType === 'direct' && chosenProvider ? chosenProvider.distance : (providers.length ? providers.length + ' nearby' : 'Sent to pros in your area')">Sent to pros in your area</span>
                        </span></div>
                    </div>
                    <div class="h-px bg-line"></div>
                    <div class="flex flex-col gap-2">
                        <div class="flex items-baseline justify-between"><span class="font-bold">Deposit due now</span><span class="text-2xl font-extrabold">{{ $service['deposit'] }}</span></div>
                        <p class="text-[13px] leading-[1.55] text-body">The rest is billed after the job, based on the quote you approve. Your deposit is credited to it.</p>
                    </div>
                    <button type="submit" class="btn-cta min-h-[54px] rounded-[14px] text-base">{{ $customer ? 'Continue to payment' : 'Log in to continue' }}<x-customer.icon name="arrow-right" :size="18" /></button>
                    <p class="text-center text-xs leading-normal text-muted">You can cancel any time before work starts.</p>
                </div>
                <div class="flex items-start gap-3 rounded-2xl bg-brand-tint p-[18px]">
                    <x-customer.icon name="shield-check" class="text-brand-dark" />
                    <span class="text-[13px] leading-[1.55] text-brand-deep">No work starts until you approve your pro's quote.</span>
                </div>
            </aside>
        </form>

        @if ($customer)
            {{-- Add-address dialog: saves over fetch so the booking details above are kept --}}
            <dialog x-ref="addressDialog" aria-labelledby="address-dialog-title"
                    class="m-auto w-[min(560px,calc(100vw-32px))] overflow-visible rounded-3xl bg-white p-0 shadow-[0_24px_60px_rgba(15,23,42,.25)] backdrop:bg-slate-900/50">
                <form x-on:submit.prevent="save($el)" class="flex flex-col gap-5 p-7">
                    @csrf
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="address-dialog-title" class="text-[22px] font-extrabold tracking-[-0.02em]">Add an address</h2>
                        <button type="button" x-on:click="$refs.addressDialog.close()" aria-label="Close" class="grid size-11 cursor-pointer place-items-center rounded-full text-muted hover:bg-canvas hover:text-ink"><x-customer.icon name="x" /></button>
                    </div>
                    <x-customer.address-fields live-errors id-prefix="booking-address" />
                    <div class="flex flex-wrap justify-end gap-2.5">
                        <button type="button" x-on:click="$refs.addressDialog.close()" class="btn-outline min-h-12 px-5">Cancel</button>
                        <button type="submit" x-bind:disabled="saving" class="btn-cta min-h-12 px-6 disabled:opacity-60"><span x-text="saving ? 'Saving…' : 'Save and use this address'">Save and use this address</span></button>
                    </div>
                </form>
            </dialog>
        @endif
    </div>
</x-customer.layout>
