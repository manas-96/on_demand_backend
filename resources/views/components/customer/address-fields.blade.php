@props(['liveErrors' => false, 'idPrefix' => 'address'])
{{--
    New-address fields: label, Google address search (or current location), flat/house number, landmark.
    $liveErrors: inside the booking dialog, errors come back as JSON into the parent's Alpine `errors`.
--}}
@php
    $urls = [
        'autocomplete' => route('customer.places.autocomplete'),
        'details' => route('customer.places.details'),
        'reverse' => route('customer.places.reverse'),
    ];
    // The map opens on the customer's default (or latest) saved address, else the configured default area.
    $nearestSaved = auth()->user()?->customerAddresses()->orderByDesc('is_default')->latest('id')->first(['latitude', 'longitude']);
    $map = [
        'key' => config('services.google.map_key'),
        'center' => $nearestSaved
            ? ['lat' => (float) $nearestSaved->latitude, 'lng' => (float) $nearestSaved->longitude, 'zoom' => 15]
            : config('services.google.map_default_center'),
    ];
    $liveError = fn (string $field) => $liveErrors
        ? '<span x-show="errors.'.$field.'" x-text="errors.'.$field.'?.[0]" class="text-[13px] font-semibold text-red-700" x-cloak></span>'
        : '';
@endphp
<div x-data="addressSearch(@js($urls), @js($map))" x-on:address-saved.window="reset()" class="flex flex-col gap-[18px]">
    <fieldset class="flex flex-col gap-2.5">
        <legend class="mb-2.5 text-sm font-semibold">Label</legend>
        <div class="flex flex-wrap gap-2">
            @foreach (['Home', 'Work', 'Other'] as $label)
                <label class="press inline-flex min-h-[42px] cursor-pointer items-center rounded-full border border-line-strong bg-white px-[18px] text-sm font-semibold text-slate-700 has-checked:border-brand has-checked:bg-brand-tint has-checked:text-brand-dark has-focus-visible:outline-2 has-focus-visible:outline-brand">
                    <input type="radio" name="label" value="{{ $label }}" class="sr-only" @checked(old('label', 'Home') === $label)>{{ $label }}
                </label>
            @endforeach
        </div>
    </fieldset>

    <div class="flex flex-col gap-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <label for="{{ $idPrefix }}-search" class="text-sm font-semibold">Address</label>
            <span class="flex flex-wrap items-center gap-x-4">
                <button type="button" x-on:click="toggleMap()" x-bind:aria-expanded="mapOpen" aria-controls="{{ $idPrefix }}-map-panel" class="link inline-flex min-h-10 cursor-pointer items-center gap-1.5 text-sm font-bold">
                    <x-customer.icon name="map" :size="16" /><span x-text="mapOpen ? 'Hide map' : 'Choose address from map'">Choose address from map</span>
                </button>
                <button type="button" x-on:click="locate()" x-bind:disabled="locating" class="link inline-flex min-h-10 cursor-pointer items-center gap-1.5 text-sm font-bold disabled:opacity-60">
                    <x-customer.icon name="locate" :size="16" /><span x-text="locating ? 'Finding you…' : 'Use my current location'">Use my current location</span>
                </button>
            </span>
        </div>
        <div class="relative" x-on:click.outside="open = false">
            <span class="flex min-h-[52px] items-center gap-2.5 rounded-xl border border-line-strong bg-white px-3.5 text-muted focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-brand"
                  x-bind:class="picked ? '!border-green-600' : ''">
                <x-customer.icon name="search" :size="18" />
                <input id="{{ $idPrefix }}-search" type="text" x-model="query" x-on:input="onInput()" x-on:keydown="onKeydown($event)" x-on:focus="open = suggestions.length > 0"
                       autocomplete="off" role="combobox" aria-autocomplete="list" aria-controls="{{ $idPrefix }}-suggestions" x-bind:aria-expanded="open"
                       placeholder="Start typing your street address" class="w-full min-w-0 bg-transparent text-[15px] text-ink outline-none">
                <span x-show="loading" x-cloak class="size-4 flex-none animate-spin rounded-full border-2 border-line-strong border-t-brand" aria-hidden="true"></span>
                <span x-show="picked && !loading" x-cloak class="flex-none text-green-700"><x-customer.icon name="check" :size="18" class="[stroke-width:2.6]" /></span>
            </span>
            <ul id="{{ $idPrefix }}-suggestions" role="listbox" x-show="open" x-cloak
                class="absolute inset-x-0 top-[calc(100%+6px)] z-20 max-h-72 overflow-y-auto rounded-xl border border-line bg-white py-1.5 shadow-[0_16px_40px_rgba(15,23,42,.14)]">
                <template x-for="(suggestion, index) in suggestions" :key="suggestion.place_id + index">
                    <li role="option" x-bind:aria-selected="index === active" x-on:click="choose(suggestion)" x-on:mouseenter="active = index"
                        class="flex cursor-pointer items-start gap-2.5 px-3.5 py-2.5" x-bind:class="index === active ? 'bg-brand-tint' : ''">
                        <x-customer.icon name="pin" :size="16" class="mt-0.5 flex-none text-muted" />
                        <span class="flex min-w-0 flex-col">
                            <span class="truncate text-sm font-semibold text-ink" x-text="suggestion.main_text"></span>
                            <span class="truncate text-[13px] text-muted" x-text="suggestion.secondary_text"></span>
                        </span>
                    </li>
                </template>
                <li x-show="!suggestions.length" class="px-3.5 py-3 text-sm text-body">No matching addresses. Try adding the city or ZIP code.</li>
            </ul>
        </div>
        {{-- Map picker: search above moves the pin; drag the pin or click the map to fine-tune. --}}
        <div id="{{ $idPrefix }}-map-panel" x-show="mapOpen" x-cloak class="flex flex-col gap-2">
            <div class="relative h-72 overflow-hidden rounded-xl border border-line-strong bg-canvas">
                <div x-ref="map" class="absolute inset-0" role="application" aria-label="Map. Drag the pin to the job address."></div>
                <span x-show="mapLoading" class="absolute inset-0 grid place-items-center text-sm text-muted">Loading map…</span>
            </div>
            <span class="text-[13px] text-muted">Search for the area, then drag the pin to the exact door. You can also click the map.</span>
        </div>
        <input type="hidden" name="address_line" x-bind:value="address_line">
        <input type="hidden" name="latitude" x-bind:value="latitude">
        <input type="hidden" name="longitude" x-bind:value="longitude">
        <span x-show="error" x-text="error" x-cloak class="text-[13px] font-semibold text-red-700"></span>
        @unless ($liveErrors)
            @error('address_line')<span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>@enderror
        @endunless
        {!! $liveError('address_line') !!}
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-customer.field label="Apt, suite or house no." name="house_no" autocomplete="address-line2" optional maxlength="255" />
        <x-customer.field label="Landmark" name="landmark" optional maxlength="255" placeholder="e.g. Opposite the park" />
    </div>
    {!! $liveError('house_no') !!}

    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-slate-700"><input type="checkbox" name="is_default" value="1" class="size-5 accent-brand" @checked(old('is_default'))>Make this my default address</label>
</div>
