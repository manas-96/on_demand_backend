@extends('layouts.admin')

@section('title', 'Add New Service Provider')

@php
    $providerType = old('provider_type', 'company');
    $typeCard = 'flex cursor-pointer flex-col gap-1 rounded-xl border-2 border-slate-800 bg-slate-950 p-4 transition has-[:checked]:border-amber-400 has-[:checked]:bg-amber-400/5 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-amber-400';
@endphp

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Register New Service Provider</h2>
            <p class="text-xs text-slate-400 mt-1">Add a company or an independent pro. The account is approved right away and needs no email code.</p>
        </div>
        <a href="{{ route('admin.providers.index') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-sm font-semibold border border-slate-700 transition">
            &larr; Back to Providers
        </a>
    </div>

    <!-- Form Panel -->
    <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6 md:p-8 backdrop-blur-xl space-y-6">
        @if ($errors->any())
            <div data-error-summary class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 text-sm space-y-1">
                @foreach ($errors->all() as $error)
                    <div>• {{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.providers.store') }}" enctype="multipart/form-data" class="space-y-6" id="provider-create-form">
            @csrf

            <!-- Provider type: same two types as the signup page -->
            <fieldset>
                <legend class="text-xs font-bold uppercase tracking-wider text-amber-400 border-b border-slate-800 pb-2 w-full mb-4">Provider Type</legend>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <label class="{{ $typeCard }}">
                        <input type="radio" name="provider_type" value="company" class="sr-only" @checked($providerType === 'company')>
                        <span class="text-sm font-bold text-white">🏢 Company with technicians</span>
                        <span class="text-xs text-slate-400">Adds a team, assigns jobs to them, and tracks them in the field.</span>
                    </label>
                    <label class="{{ $typeCard }}">
                        <input type="radio" name="provider_type" value="individual" class="sr-only" @checked($providerType === 'individual')>
                        <span class="text-sm font-bold text-white">🧰 Independent pro</span>
                        <span class="text-xs text-slate-400">Works alone and does every job in the mobile app. Listed under their own name.</span>
                    </label>
                </div>
            </fieldset>

            <!-- Section 1: Company Information -->
            <div class="space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-amber-400 border-b border-slate-800 pb-2">1. <span data-provider-type="company">Company & Business Details</span><span data-provider-type="individual">Location & Service Area</span></h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4" data-provider-type="company">
                    <div>
                        <label for="company_name" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Company Name *</label>
                        <input type="text" id="company_name" name="company_name" value="{{ old('company_name') }}" required data-required-for="company" placeholder="e.g. Apex Home Services" 
                               class="w-full bg-slate-950 border border-slate-800 text-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-400 transition">
                    </div>

                    <div>
                        <label for="business_registration" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Business Registration #</label>
                        <input type="text" id="business_registration" name="business_registration" value="{{ old('business_registration') }}" placeholder="e.g. REG-2026-9901" 
                               class="w-full bg-slate-950 border border-slate-800 text-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-400 transition">
                    </div>
                </div>

                <!-- Google Places Auto-Fetch Address Field -->
                <div>
                    <label for="address" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Full Street Address * (Google Auto-fetch Address)</label>
                    <div class="relative">
                        <input type="text" id="address" name="address" value="{{ old('address') }}" required autocomplete="off"
                               placeholder="Start typing street address or location for Google suggestions..." 
                               class="w-full bg-slate-950 border border-slate-800 text-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-400 transition">

                        <!-- Auto-fetch Address Suggestions Dropdown -->
                        <div id="address-suggestions" class="hidden absolute left-0 right-0 top-full mt-1 bg-slate-900 border border-slate-800 rounded-xl shadow-2xl z-50 max-h-60 overflow-y-auto">
                        </div>
                    </div>

                    <p id="location-status" class="mt-2 text-xs text-slate-400">Pick a suggestion to set the location. Jobs are matched by distance from it.</p>
                    <details id="coordinates" class="mt-2 text-xs text-slate-400" @if ($errors->hasAny(['latitude', 'longitude'])) open @endif>
                        <summary class="cursor-pointer hover:text-slate-200">Coordinates (filled in from the address)</summary>
                        <div class="grid grid-cols-2 gap-3 mt-3">
                            <input type="number" step="any" min="-90" max="90" id="latitude" name="latitude" value="{{ old('latitude') }}" aria-label="Latitude" placeholder="Latitude (e.g. 40.7128)" class="w-full bg-slate-950 border border-slate-800 text-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-400 transition">
                            <input type="number" step="any" min="-180" max="180" id="longitude" name="longitude" value="{{ old('longitude') }}" aria-label="Longitude" placeholder="Longitude (e.g. -74.0060)" class="w-full bg-slate-950 border border-slate-800 text-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-400 transition">
                        </div>
                    </details>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="service_radius_km" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Service Radius (km) *</label>
                        <input type="number" step="0.5" min="1" max="500" id="service_radius_km" name="service_radius_km" value="{{ old('service_radius_km', 25) }}" required 
                               class="w-full bg-slate-950 border border-slate-800 text-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-400 transition">
                    </div>

                    <div>
                        <label for="commission" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Platform Commission Rate (%) *</label>
                        <input type="number" step="0.01" min="0" max="100" id="commission" name="commission" value="{{ old('commission', number_format($defaultCommission ?? 10.00, 2)) }}" required 
                               class="w-full bg-slate-950 border border-slate-800 text-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-400 transition">
                        <span class="text-[11px] text-slate-500 mt-1 block">Default platform fee fetched from System Settings</span>
                    </div>
                </div>
            </div>

            <!-- Section 2: Contact Person & User Credentials -->
            <div class="space-y-4 pt-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-amber-400 border-b border-slate-800 pb-2">2. <span data-provider-type="company">Contact Person & Account Access</span><span data-provider-type="individual">Pro & Account Access</span></h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2"><span data-provider-type="company">Contact Name *</span><span data-provider-type="individual">Full Name *</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" required placeholder="e.g. Robert Smith" 
                               class="w-full bg-slate-950 border border-slate-800 text-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-400 transition">
                    </div>

                    <div>
                        <label for="phone" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Phone Number<span data-provider-type="individual"> *</span></label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone') }}" data-required-for="individual" placeholder="e.g. +1 (555) 234-5678" 
                               class="w-full bg-slate-950 border border-slate-800 text-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-400 transition">
                    </div>
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Login Email Address *</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="e.g. provider@apexservices.com" 
                           class="w-full bg-slate-950 border border-slate-800 text-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-400 transition">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Password *</label>
                        <input type="password" id="password" name="password" required placeholder="Minimum 8 characters" 
                               class="w-full bg-slate-950 border border-slate-800 text-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-400 transition">
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Confirm Password *</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required placeholder="Re-enter password" 
                               class="w-full bg-slate-950 border border-slate-800 text-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-400 transition">
                    </div>
                </div>
            </div>

            <!-- Section 3: Service Categories Offered (Clickable Parent Categories) -->
            @if(isset($categories) && $categories->count() > 0)
                <div class="space-y-4 pt-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-amber-400 border-b border-slate-800 pb-2">3. Service Categories Offered *</h3>
                    <p class="text-xs text-slate-400">Click on any parent service category below to view and select its offered subcategories.</p>

                    <div class="space-y-3 max-h-[500px] overflow-y-auto pr-1">
                        @foreach($categories as $parent)
                            @php
                                $subcategories = $parent->subcategories;
                                $hasSubs = $subcategories->count() > 0;
                                $checkedCount = 0;
                                if (is_array(old('categories'))) {
                                    $checkedCount = $subcategories->filter(fn($sub) => in_array($sub->id, old('categories')))->count();
                                }
                            @endphp
                            <div class="bg-slate-950/60 border border-slate-800/80 rounded-2xl overflow-hidden transition">
                                <!-- Clickable Parent Category Header -->
                                <button type="button" 
                                        onclick="toggleCategoryAccordion('parent-cat-{{ $parent->id }}')" 
                                        class="w-full px-5 py-3.5 flex items-center justify-between bg-slate-900/90 hover:bg-slate-800/90 transition text-left focus:outline-none group">
                                    <div class="flex items-center space-x-3 min-w-0">
                                        <div class="w-9 h-9 rounded-xl bg-amber-400/10 border border-amber-400/20 flex items-center justify-center text-amber-400 font-bold shrink-0">
                                            📁
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-sm font-bold text-white group-hover:text-amber-400 transition truncate">{{ $parent->name }}</div>
                                            <div class="text-xs text-slate-400 font-medium flex items-center space-x-2 mt-0.5">
                                                <span>{{ $hasSubs ? $subcategories->count() . ' Subcategories' : 'Primary Category' }}</span>
                                                <span id="selected-badge-{{ $parent->id }}" class="px-2 py-0.5 rounded-full bg-amber-400/20 text-amber-400 text-[10px] font-bold {{ $checkedCount > 0 ? '' : 'hidden' }}">
                                                    <span id="selected-count-{{ $parent->id }}">{{ $checkedCount }}</span> Selected
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2 text-slate-400 shrink-0">
                                        <span class="text-xs font-semibold text-amber-400/80 hidden sm:inline">Click to view</span>
                                        <svg id="chevron-{{ $parent->id }}" class="w-5 h-5 transform transition-transform duration-200 {{ $checkedCount > 0 ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                        </svg>
                                    </div>
                                </button>

                                <!-- Subcategories Container -->
                                <div id="parent-cat-{{ $parent->id }}" class="{{ $checkedCount > 0 ? '' : 'hidden' }} p-4 border-t border-slate-800/60 bg-slate-950/40 space-y-3">
                                    @if($hasSubs)
                                        <div class="flex items-center justify-between pb-2 text-xs text-slate-400 border-b border-slate-800/40">
                                            <span>Select available services under <strong>{{ $parent->name }}</strong>:</span>
                                            <button type="button" onclick="toggleSelectAllParent('{{ $parent->id }}')" class="text-amber-400 hover:text-amber-300 font-semibold text-xs transition">
                                                Toggle Select All
                                            </button>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            @foreach($subcategories as $category)
                                                @php
                                                    $isChecked = is_array(old('categories')) && in_array($category->id, old('categories'));
                                                @endphp
                                                <label class="flex items-center space-x-3 p-3 rounded-xl bg-slate-900 border border-slate-800/80 cursor-pointer hover:border-amber-400/50 transition">
                                                    <input type="checkbox" 
                                                           name="categories[]" 
                                                           value="{{ $category->id }}" 
                                                           data-parent-id="{{ $parent->id }}"
                                                           onchange="updateParentBadge('{{ $parent->id }}')"
                                                           {{ $isChecked ? 'checked' : '' }}
                                                           class="category-checkbox-{{ $parent->id }} w-4 h-4 rounded text-amber-400 bg-slate-950 border-slate-700 focus:ring-amber-400">
                                                    <div class="flex items-center space-x-2.5 min-w-0 flex-1">
                                                        @if($category->image)
                                                            @if(Str::startsWith($category->image, ['http://', 'https://']))
                                                                <img src="{{ $category->image }}" alt="{{ $category->name }}" class="w-7 h-7 object-cover rounded-lg border border-slate-700 shrink-0">
                                                            @else
                                                                <img src="{{ asset('storage/' . $category->image) }}" alt="{{ $category->name }}" class="w-7 h-7 object-cover rounded-lg border border-slate-700 shrink-0">
                                                            @endif
                                                        @else
                                                            <div class="w-7 h-7 rounded-lg bg-amber-400/10 border border-amber-400/20 flex items-center justify-center text-amber-400 text-xs font-bold shrink-0">
                                                                {{ strtoupper(substr($category->name, 0, 2)) }}
                                                            </div>
                                                        @endif
                                                        <div class="min-w-0 flex-1">
                                                            <div class="text-xs font-semibold text-white truncate">{{ $category->name }}</div>
                                                        </div>
                                                    </div>
                                                </label>
                                            @endforeach
                                        </div>
                                    @else
                                        @php
                                            $isChecked = is_array(old('categories')) && in_array($parent->id, old('categories'));
                                        @endphp
                                        <label class="flex items-center space-x-3 p-3 rounded-xl bg-slate-900 border border-slate-800/80 cursor-pointer hover:border-amber-400/50 transition">
                                            <input type="checkbox" 
                                                   name="categories[]" 
                                                   value="{{ $parent->id }}" 
                                                   data-parent-id="{{ $parent->id }}"
                                                   onchange="updateParentBadge('{{ $parent->id }}')"
                                                   {{ $isChecked ? 'checked' : '' }}
                                                   class="category-checkbox-{{ $parent->id }} w-4 h-4 rounded text-amber-400 bg-slate-950 border-slate-700 focus:ring-amber-400">
                                            <span class="text-xs font-semibold text-white">Select {{ $parent->name }}</span>
                                        </label>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Section 4: Verification documents, per provider type -->
            <div class="space-y-4 pt-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-amber-400 border-b border-slate-800 pb-2">4. Verification Documents *</h3>
                <p class="text-xs text-slate-400">Only admins can open these. PDF or image (photo: image only), up to 10 MB each.@if ($errors->any()) <span class="text-amber-400">Please choose the files again.</span>@endif</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach (\App\Enums\ProviderDocumentType::cases() as $document)
                        @php
                            $neededBy = collect(\App\Enums\ProviderType::cases())->filter(fn ($type) => in_array($document, $type->requiredDocuments(), true))->map->value->implode(' ');
                        @endphp
                        <div data-provider-type="{{ $neededBy }}">
                            <label for="{{ $document->field() }}" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">{{ $document === \App\Enums\ProviderDocumentType::Photo ? 'Photo of the pro' : $document->label() }} *</label>
                            <input type="file" id="{{ $document->field() }}" name="{{ $document->field() }}" data-required-for="{{ $neededBy }}" required
                                   accept="{{ collect($document->allowedMimes())->map(fn ($ext) => '.'.$ext)->implode(',') }}"
                                   class="w-full text-sm text-slate-300 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-800 file:px-3 file:py-2 file:text-slate-200">
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Submit buttons -->
            <div class="pt-4 flex items-center justify-end space-x-3 border-t border-slate-800">
                <a href="{{ route('admin.providers.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-800 text-slate-300 font-semibold text-sm hover:bg-slate-700 transition">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-amber-400 to-yellow-500 text-slate-950 font-bold text-sm shadow-lg shadow-amber-500/20 hover:brightness-110 transition">
                    Register Provider
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Company vs independent pro: show the fields and documents each type needs, and only require those.
    (() => {
        const form = document.getElementById('provider-create-form');
        const apply = () => {
            const type = form.querySelector('input[name="provider_type"]:checked')?.value ?? 'company';
            form.querySelectorAll('[data-provider-type]').forEach((el) => {
                const visible = el.dataset.providerType.split(' ').includes(type);
                el.hidden = !visible;
                el.style.display = visible ? '' : 'none';
                el.querySelectorAll('input, select, textarea').forEach((input) => { input.disabled = !visible; });
            });
            form.querySelectorAll('[data-required-for]').forEach((input) => {
                input.required = input.dataset.requiredFor.split(' ').includes(type);
            });
        };
        form.querySelectorAll('input[name="provider_type"]').forEach((radio) => radio.addEventListener('change', apply));
        apply();

        form.addEventListener('submit', (event) => {
            if (form.elements.latitude.value && form.elements.longitude.value) { return; }
            event.preventDefault();
            const status = document.getElementById('location-status');
            status.textContent = 'Pick the address from the suggestions, or enter its coordinates below.';
            status.className = 'mt-2 text-xs text-rose-400';
            document.getElementById('coordinates').open = true;
            status.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    })();

    document.addEventListener('DOMContentLoaded', function() {
        const addressInput = document.getElementById('address');
        const suggestionsBox = document.getElementById('address-suggestions');
        const latInput = document.getElementById('latitude');
        const lngInput = document.getElementById('longitude');

        if (!addressInput || !suggestionsBox) return;

        let debounceTimer = null;

        addressInput.addEventListener('input', function() {
            const query = this.value.trim();
            if (query.length < 2) {
                suggestionsBox.classList.add('hidden');
                suggestionsBox.innerHTML = '';
                return;
            }

            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                fetch(`{{ route('admin.places.autocomplete') }}?query=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(data => {
                        if (Array.isArray(data) && data.length > 0) {
                            renderSuggestions(data);
                        } else {
                            suggestionsBox.classList.add('hidden');
                            suggestionsBox.innerHTML = '';
                        }
                    })
                    .catch(err => {
                        console.error('Place autocomplete error:', err);
                        suggestionsBox.classList.add('hidden');
                    });
            }, 300);
        });

        function renderSuggestions(items) {
            suggestionsBox.innerHTML = '';
            items.forEach(item => {
                const div = document.createElement('div');
                div.className = 'px-4 py-2.5 text-xs text-slate-200 hover:bg-amber-400/10 hover:text-amber-400 cursor-pointer border-b border-slate-800/50 last:border-0 flex items-start space-x-2 transition';
                
                const mainText = item.main_text || item.description;
                const secondaryText = item.secondary_text ? `<span class="block text-[11px] text-slate-400 font-normal mt-0.5">${item.secondary_text}</span>` : '';

                div.innerHTML = `
                    <span class="text-amber-400 font-bold shrink-0 mt-0.5">📍</span>
                    <div class="overflow-hidden">
                        <span class="font-semibold text-slate-200 block truncate">${mainText}</span>
                        ${secondaryText}
                    </div>
                `;

                div.addEventListener('click', function() {
                    addressInput.value = item.description || item.main_text;
                    
                    if (item.lat !== undefined && item.lat !== null) {
                        setCoordinates(item.lat, item.lng);
                        suggestionsBox.classList.add('hidden');
                        return;
                    }

                    if (item.place_id) {
                        fetch(`{{ route('admin.places.details') }}?place_id=${encodeURIComponent(item.place_id)}`)
                            .then(res => res.json())
                            .then(details => {
                                if (details.formatted_address) {
                                    addressInput.value = details.formatted_address;
                                }
                                if (details.lat && details.lng) {
                                    setCoordinates(details.lat, details.lng);
                                }
                            })
                            .catch(err => console.error('Details fetch error:', err));
                    }
                    suggestionsBox.classList.add('hidden');
                });
                suggestionsBox.appendChild(div);
            });
            suggestionsBox.classList.remove('hidden');
        }

        function setCoordinates(lat, lng) {
            latInput.value = parseFloat(lat);
            lngInput.value = parseFloat(lng);
            [latInput, lngInput].forEach((input) => input.dispatchEvent(new Event('change', { bubbles: true })));
            const status = document.getElementById('location-status');
            status.textContent = `Location set (${latInput.value}, ${lngInput.value})`;
            status.className = 'mt-2 text-xs text-emerald-400';
        }

        document.addEventListener('click', function(e) {
            if (!addressInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
                suggestionsBox.classList.add('hidden');
            }
        });
    });

    function toggleCategoryAccordion(containerId) {
        const el = document.getElementById(containerId);
        if (!el) return;

        const parentId = containerId.replace('parent-cat-', '');
        const chevron = document.getElementById('chevron-' + parentId);

        el.classList.toggle('hidden');
        if (chevron) {
            chevron.classList.toggle('rotate-180');
        }
    }

    function updateParentBadge(parentId) {
        const checkboxes = document.querySelectorAll(`.category-checkbox-${parentId}`);
        const badge = document.getElementById(`selected-badge-${parentId}`);
        const countSpan = document.getElementById(`selected-count-${parentId}`);
        
        let checkedCount = 0;
        checkboxes.forEach(cb => {
            if (cb.checked) checkedCount++;
        });

        if (countSpan) countSpan.textContent = checkedCount;
        if (badge) {
            if (checkedCount > 0) {
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }
    }

    function toggleSelectAllParent(parentId) {
        const checkboxes = document.querySelectorAll(`.category-checkbox-${parentId}`);
        let allChecked = true;
        checkboxes.forEach(cb => {
            if (!cb.checked) allChecked = false;
        });

        checkboxes.forEach(cb => {
            cb.checked = !allChecked;
        });

        updateParentBadge(parentId);
    }
</script>
@endsection
