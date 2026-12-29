import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Six-box one-time-code input: auto-advance, backspace to previous box,
 * paste a full code, and mirror the digits into a hidden "code" field.
 */
Alpine.data('otpInput', (length = 6) => ({
    digits: Array(length).fill(''),
    get code() {
        return this.digits.join('');
    },
    onInput(index, event) {
        const value = event.target.value.replace(/\D/g, '');
        if (value.length > 1) {
            this.fill(value, index);
            return;
        }
        this.digits[index] = value;
        if (value && index < length - 1) {
            this.$refs['digit' + (index + 1)].focus();
        }
    },
    onBackspace(index, event) {
        if (!this.digits[index] && index > 0) {
            event.preventDefault();
            this.digits[index - 1] = '';
            this.$refs['digit' + (index - 1)].focus();
        }
    },
    onPaste(event) {
        event.preventDefault();
        this.fill((event.clipboardData || window.clipboardData).getData('text').replace(/\D/g, ''), 0);
    },
    fill(value, start) {
        for (let i = start; i < length && value.length; i++) {
            this.digits[i] = value[0];
            value = value.slice(1);
        }
        const next = Math.min(this.digits.findIndex((d) => !d), length - 1);
        this.$refs['digit' + (next < 0 ? length - 1 : next)].focus();
    },
}));

/**
 * Counts down before the "resend code" link becomes active.
 */
Alpine.data('countdown', (seconds = 60) => ({
    left: seconds,
    init() {
        const timer = setInterval(() => {
            this.left = Math.max(0, this.left - 1);
            if (this.left === 0) {
                clearInterval(timer);
            }
        }, 1000);
    },
    get label() {
        return Math.floor(this.left / 60) + ':' + String(this.left % 60).padStart(2, '0');
    },
}));

/**
 * Rough password strength (0-4) for the sign-up meter.
 */
Alpine.data('passwordStrength', () => ({
    password: '',
    get score() {
        const p = this.password;
        let score = 0;
        if (p.length >= 8) score++;
        if (/\d/.test(p)) score++;
        if (/[^A-Za-z0-9]/.test(p)) score++;
        if (p.length >= 12 && /[a-z]/.test(p) && /[A-Z]/.test(p)) score++;
        return p ? Math.max(score, 1) : 0;
    },
    get label() {
        return ['Use 8+ characters with a number and a symbol.', 'Weak. Add numbers and a symbol.', 'Fair. Add a symbol.', 'Good. Use 8+ characters with a number and a symbol.', 'Strong password.'][this.score];
    },
}));

/**
 * Home page banner carousel: arrows, dots, swipe, and auto-advance that pauses on hover/focus
 * and is off when the visitor prefers reduced motion.
 */
Alpine.data('carousel', (count = 1, interval = 6000) => ({
    index: 0,
    count,
    paused: false,
    timer: null,
    touchStartX: null,
    init() {
        if (this.count > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            this.timer = setInterval(() => {
                if (!this.paused && !document.hidden) {
                    this.next();
                }
            }, interval);
        }
    },
    destroy() {
        clearInterval(this.timer);
    },
    go(i) {
        this.index = (i + this.count) % this.count;
    },
    next() {
        this.go(this.index + 1);
    },
    prev() {
        this.go(this.index - 1);
    },
    onTouchStart(event) {
        this.touchStartX = event.touches[0].clientX;
    },
    onTouchEnd(event) {
        if (this.touchStartX === null) {
            return;
        }
        const delta = event.changedTouches[0].clientX - this.touchStartX;
        if (Math.abs(delta) > 40) {
            delta < 0 ? this.next() : this.prev();
        }
        this.touchStartX = null;
    },
}));

/**
 * Plays a demo video in a dialog: YouTube (privacy-enhanced embed) or an uploaded file.
 */
Alpine.data('videoPlayer', () => ({
    video: null,
    open(video) {
        this.video = video;
        this.$nextTick(() => this.$refs.dialog.showModal());
    },
    close() {
        this.$refs.dialog.close();
    },
    onClosed() {
        this.video = null;
    },
    get embedUrl() {
        return this.video && this.video.youtube_id
            ? 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(this.video.youtube_id) + '?autoplay=1&rel=0'
            : null;
    },
}));

const jsonHeaders = () => ({
    Accept: 'application/json',
    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
});

/**
 * Home page search field: matching categories and services appear while typing. Enter without a
 * highlighted match still submits the form to the full results page.
 */
Alpine.data('serviceSearch', (url, initial = '') => ({
    query: initial,
    searched: '',
    suggestions: [],
    open: false,
    active: -1,
    timer: null,
    request: 0,
    onInput() {
        clearTimeout(this.timer);
        // Answers to earlier keystrokes are ignored.
        this.request++;
        this.active = -1;
        if (!this.query.trim()) {
            this.searched = '';
            this.suggestions = [];
            this.open = false;
            return;
        }
        this.timer = setTimeout(() => this.search(), 200);
    },
    async search() {
        const request = this.request;
        const term = this.query.trim();
        try {
            const response = await fetch(url + '?q=' + encodeURIComponent(term), { headers: { Accept: 'application/json' } });
            if (!response.ok) {
                throw new Error();
            }
            const data = await response.json();
            if (request !== this.request) {
                return;
            }
            this.suggestions = data.suggestions;
            this.searched = term;
            this.open = true;
        } catch {
            if (request === this.request) {
                this.open = false;
            }
        }
    },
    reopen() {
        if (this.searched && this.searched === this.query.trim()) {
            this.open = true;
        }
    },
    onKeydown(event) {
        if (!this.open) {
            return;
        }
        const count = this.suggestions.length;
        if (event.key === 'Escape') {
            event.preventDefault();
            this.open = false;
        } else if (event.key === 'ArrowDown' && count) {
            event.preventDefault();
            this.active = (this.active + 1) % count;
        } else if (event.key === 'ArrowUp' && count) {
            event.preventDefault();
            this.active = this.active <= 0 ? count - 1 : this.active - 1;
        } else if (event.key === 'Enter' && this.active >= 0) {
            event.preventDefault();
            window.location.href = this.suggestions[this.active].href;
        }
    },
}));

/**
 * Loads the Google Maps JavaScript API once per page, only when a map is first opened.
 */
let googleMapsLoader = null;
const loadGoogleMaps = (key) => {
    if (window.google?.maps?.importLibrary) {
        return Promise.resolve(window.google.maps);
    }
    googleMapsLoader ??= new Promise((resolve, reject) => {
        window.__customerMapsReady = () => resolve(window.google.maps);
        const script = document.createElement('script');
        script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&loading=async&callback=__customerMapsReady`;
        script.async = true;
        script.onerror = () => {
            googleMapsLoader = null;
            reject(new Error('map'));
        };
        document.head.appendChild(script);
    });
    return googleMapsLoader;
};

/**
 * Address search: Google suggestions through our server, then the picked place's coordinates.
 * Fills hidden address_line / latitude / longitude fields. Also "use my current location", and a map
 * whose pin can be dragged (or the map clicked) to the exact spot; the pin's point is what gets saved.
 */
Alpine.data('addressSearch', (urls, mapConfig = null) => {
    // Google objects stay outside Alpine's reactive proxies, which break them.
    let map = null;
    let marker = null;
    let pinRequest = 0;

    return {
        query: '',
        suggestions: [],
        open: false,
        active: -1,
        loading: false,
        locating: false,
        error: '',
        address_line: '',
        latitude: '',
        longitude: '',
        timer: null,
        get picked() {
            return this.latitude !== '' && this.latitude !== null;
        },
        onInput() {
            this.address_line = '';
            this.latitude = '';
            this.longitude = '';
            this.error = '';
            clearTimeout(this.timer);
            if (this.query.trim().length < 3) {
                this.suggestions = [];
                this.open = false;
                return;
            }
            this.timer = setTimeout(() => this.search(), 300);
        },
        async search() {
            this.loading = true;
            try {
                const response = await fetch(urls.autocomplete + '?query=' + encodeURIComponent(this.query.trim()), { headers: jsonHeaders() });
                this.suggestions = response.ok ? await response.json() : [];
                this.active = -1;
                this.open = true;
            } catch {
                this.error = 'Address search is unavailable right now. Please try again.';
            } finally {
                this.loading = false;
            }
        },
        onKeydown(event) {
            if (!this.open || !this.suggestions.length) {
                return;
            }
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                this.active = (this.active + 1) % this.suggestions.length;
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                this.active = (this.active - 1 + this.suggestions.length) % this.suggestions.length;
            } else if (event.key === 'Enter' && this.active >= 0) {
                event.preventDefault();
                this.choose(this.suggestions[this.active]);
            } else if (event.key === 'Escape') {
                this.open = false;
            }
        },
        async choose(suggestion) {
            this.open = false;
            this.query = suggestion.description;
            if (suggestion.lat != null && suggestion.lng != null) {
                this.set(suggestion.description, suggestion.lat, suggestion.lng);
                return;
            }
            this.loading = true;
            try {
                const response = await fetch(urls.details + '?place_id=' + encodeURIComponent(suggestion.place_id), { headers: jsonHeaders() });
                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.message);
                }
                this.set(data.formatted_address || suggestion.description, data.lat, data.lng);
            } catch (error) {
                this.error = error.message || 'We couldn’t find that address. Try another one.';
            } finally {
                this.loading = false;
            }
        },
        locate() {
            if (!navigator.geolocation) {
                this.error = 'Your browser can’t share your location. Search for your address instead.';
                return;
            }
            this.locating = true;
            this.error = '';
            navigator.geolocation.getCurrentPosition(async (position) => {
                try {
                    const { latitude, longitude } = position.coords;
                    const response = await fetch(urls.reverse + `?lat=${latitude}&lng=${longitude}`, { headers: jsonHeaders() });
                    const data = await response.json();
                    if (!response.ok) {
                        throw new Error(data.message);
                    }
                    this.set(data.formatted_address, data.lat, data.lng);
                } catch (error) {
                    this.error = error.message || 'We couldn’t find an address for your location.';
                } finally {
                    this.locating = false;
                }
            }, () => {
                this.locating = false;
                this.error = 'We couldn’t get your location. Search for your address instead.';
            }, { timeout: 10000 });
        },
        set(line, latitude, longitude) {
            this.address_line = line;
            this.query = line;
            this.latitude = latitude;
            this.longitude = longitude;
            this.movePin();
            this.announce();
        },
        /** Picking a suggestion or a map point isn't typing, so tell the form its address changed. */
        announce() {
            this.$nextTick(() => this.$root.dispatchEvent(new Event('change', { bubbles: true })));
        },
        reset() {
            this.set('', '', '');
            this.suggestions = [];
            this.open = false;
            this.error = '';
        },
        mapOpen: false,
        mapLoading: false,
        async toggleMap() {
            this.mapOpen = !this.mapOpen;
            if (!this.mapOpen || map || !mapConfig) {
                return;
            }
            this.mapLoading = true;
            try {
                const maps = await loadGoogleMaps(mapConfig.key);
                const [{ Map }, { Marker }] = await Promise.all([maps.importLibrary('maps'), maps.importLibrary('marker')]);
                const start = this.picked
                    ? { lat: Number(this.latitude), lng: Number(this.longitude), zoom: 17 }
                    : mapConfig.center;
                const position = { lat: start.lat, lng: start.lng };

                map = new Map(this.$refs.map, {
                    center: position,
                    zoom: start.zoom,
                    streetViewControl: false,
                    mapTypeControl: false,
                    fullscreenControl: false,
                    clickableIcons: false,
                });
                marker = new Marker({ map, position, draggable: true, title: 'Drag to the job address' });
                marker.addListener('dragend', (event) => this.pinAt(event.latLng.lat(), event.latLng.lng()));
                map.addListener('click', (event) => {
                    marker.setPosition(event.latLng);
                    this.pinAt(event.latLng.lat(), event.latLng.lng());
                });
            } catch {
                this.mapOpen = false;
                this.error = 'The map couldn’t load. Search for the address instead.';
            } finally {
                this.mapLoading = false;
            }
        },
        /** Keeps the pin on the chosen address when it comes from search or "use my location". */
        movePin() {
            if (!marker || this.latitude === '' || this.latitude === null) {
                return;
            }
            const position = { lat: Number(this.latitude), lng: Number(this.longitude) };
            marker.setPosition(position);
            map.panTo(position);
            if (map.getZoom() < 15) {
                map.setZoom(17);
            }
        },
        /** The pin was dragged or the map clicked: look up the address there, keeping the pin's exact point. */
        async pinAt(latitude, longitude) {
            const request = ++pinRequest;
            this.error = '';
            this.loading = true;
            try {
                const response = await fetch(urls.reverse + `?lat=${latitude}&lng=${longitude}`, { headers: jsonHeaders() });
                const data = await response.json();
                if (request !== pinRequest) {
                    return;
                }
                if (!response.ok) {
                    throw new Error(data.message);
                }
                this.address_line = data.formatted_address;
                this.query = data.formatted_address;
                this.latitude = latitude;
                this.longitude = longitude;
                this.announce();
            } catch {
                if (request === pinRequest) {
                    this.address_line = '';
                    this.latitude = '';
                    this.longitude = '';
                    this.error = 'We couldn’t find an address at that spot. Move the pin a little.';
                }
            } finally {
                if (request === pinRequest) {
                    this.loading = false;
                }
            }
        },
    };
});

/**
 * Date and time picker with quick presets, the same choices as the app's. "Today" and "already passed" follow
 * the given timezone, or the visitor's own.
 */
Alpine.data('schedulePicker', (config) => ({
    date: config.date || '',
    time: config.time || '',
    timePresets: ['09:00', '11:30', '14:00', '17:00'],
    touched: false,
    now: '',
    clock: null,
    init() {
        this.tick();
        this.clock = setInterval(() => this.tick(), 30000);
        if (!this.date) {
            this.date = this.today;
        }
        if (!this.time) {
            this.suggestTime();
        }
        this.$watch('date', () => this.changed());
        this.$watch('time', () => this.changed());
        this.$watch('now', () => this.changed());
        this.$nextTick(() => this.changed());
    },
    destroy() {
        clearInterval(this.clock);
    },
    /** The current local minute as "2026-12-22 14:05". */
    tick() {
        this.now = new Intl.DateTimeFormat('sv-SE', {
            timeZone: config.timezone || undefined, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit',
        }).format(new Date());
    },
    get today() {
        return this.now.slice(0, 10);
    },
    get lastDay() {
        return this.addDays(config.daysAhead);
    },
    get dayPresets() {
        return [{ label: 'Today', value: this.today }, { label: 'Tomorrow', value: this.addDays(1) }];
    },
    addDays(days) {
        const day = new Date(this.today + 'T00:00:00Z');
        day.setUTCDate(day.getUTCDate() + days);
        return day.toISOString().slice(0, 10);
    },
    isPast(time) {
        return !!time && !!this.date && `${this.date} ${time}` < this.now;
    },
    /** The next preset still open today, else the next full hour, else tomorrow. */
    suggestTime() {
        if (this.date !== this.today) {
            this.time = '11:30';
            return;
        }
        const nextHour = Number(this.now.slice(11, 13)) + 1;
        const open = this.timePresets.find((time) => !this.isPast(time));
        if (!open && nextHour > 23) {
            this.date = this.addDays(1);
            this.time = '11:30';
            return;
        }
        this.time = open ?? String(nextHour).padStart(2, '0') + ':00';
    },
    onDate() {
        if (this.isPast(this.time)) {
            this.suggestTime();
        }
    },
    pickDate(date) {
        this.date = date;
        this.onDate();
        this.announce(this.$refs.date);
    },
    pickTime(time) {
        this.time = time;
        this.announce(this.$refs.time);
    },
    /** Presets aren't typing, so tell the form the field changed (clears its error). */
    announce(input) {
        this.$nextTick(() => input.dispatchEvent(new Event('change', { bubbles: true })));
    },
    changed() {
        this.$refs.time.setCustomValidity(this.isPast(this.time) ? 'That time has already passed today. Choose a later time or another day.' : '');
        this.$dispatch('schedule-changed', { date: this.dateLabel, time: this.time ? this.timeLabel(this.time) : 'Choose a time' });
    },
    get dateLabel() {
        if (!this.date) {
            return 'Choose a date';
        }
        const preset = this.dayPresets.find((day) => day.value === this.date);
        const label = new Date(this.date + 'T00:00:00Z').toLocaleDateString('en-US', { timeZone: 'UTC', weekday: 'short', month: 'short', day: 'numeric' });
        return preset ? `${preset.label}, ${label}` : label;
    },
    timeLabel(time) {
        const [hour, minute] = time.split(':').map(Number);
        return `${hour % 12 || 12}:${String(minute).padStart(2, '0')} ${hour < 12 ? 'AM' : 'PM'}`;
    },
    openPicker(input) {
        try {
            input.showPicker();
        } catch {
            // Not supported here: the field can still be typed in.
        }
    },
}));

/**
 * Booking form: saved-address choice plus an "add address" dialog that saves without leaving the form,
 * and the pros who cover the selected address (send to all of them, or pick one).
 */
Alpine.data('bookingAddresses', (config) => ({
    addresses: config.addresses,
    selected: config.selected === null ? '' : String(config.selected),
    saving: false,
    errors: {},
    requestType: config.requestType || 'broadcast',
    targetProvider: config.targetProvider ? String(config.targetProvider) : '',
    providers: [],
    providersLoading: false,
    providersError: '',
    providersFor: null,
    init() {
        this.$watch('selected', () => this.loadProviders());
        this.loadProviders();
    },
    get current() {
        return this.addresses.find((address) => String(address.id) === this.selected) ?? null;
    },
    get chosenProvider() {
        return this.providers.find((provider) => String(provider.id) === this.targetProvider) ?? null;
    },
    async loadProviders() {
        if (!config.providersUrl || !this.selected || this.providersFor === this.selected) {
            return;
        }
        const addressId = this.selected;
        this.providersFor = addressId;
        this.providersLoading = true;
        this.providersError = '';
        try {
            const response = await fetch(config.providersUrl + '?address_id=' + encodeURIComponent(addressId), { headers: jsonHeaders() });
            if (!response.ok) {
                throw new Error();
            }
            const data = await response.json();
            if (this.selected !== addressId) {
                return;
            }
            this.providers = data.providers;
            // A pro picked for another address may not cover this one.
            if (this.targetProvider && !this.chosenProvider) {
                this.targetProvider = '';
            }
            if (!this.providers.length && this.requestType === 'direct') {
                this.requestType = 'broadcast';
            }
        } catch {
            this.providers = [];
            this.providersFor = null;
            this.providersError = 'We couldn’t load nearby pros. Your request can still go to all pros in your area.';
        } finally {
            this.providersLoading = false;
        }
    },
    choosePro(provider) {
        this.requestType = 'direct';
        this.targetProvider = String(provider.id);
    },
    openDialog() {
        this.errors = {};
        this.$refs.addressDialog.showModal();
    },
    /** Editing a field in the dialog removes its error; the address search box has no name of its own. */
    clearError(event) {
        delete this.errors[event.target.name || 'address_line'];
    },
    async save(form) {
        this.saving = true;
        this.errors = {};
        try {
            const response = await fetch(config.storeUrl, { method: 'POST', headers: jsonHeaders(), body: new FormData(form) });
            const data = await response.json();
            if (response.status === 422) {
                this.errors = data.errors ?? {};
                return;
            }
            if (!response.ok) {
                throw new Error(data.message);
            }
            if (data.address.is_default) {
                this.addresses.forEach((address) => (address.is_default = false));
            }
            this.addresses.unshift(data.address);
            this.selected = String(data.address.id);
            form.reset();
            window.dispatchEvent(new CustomEvent('address-saved'));
            this.$refs.addressDialog.close();
        } catch (error) {
            this.errors = { address_line: [error.message || 'We couldn’t save that address. Please try again.'] };
        } finally {
            this.saving = false;
        }
    },
}));

/**
 * Stripe Payment Element for the booking deposit. After a successful payment the hidden form posts
 * the PaymentIntent id so the server confirms it (redirect-based methods come back via returnUrl).
 */
Alpine.data('stripeCheckout', (config) => ({
    ready: false,
    paying: false,
    error: '',
    stripe: null,
    elements: null,
    init() {
        if (typeof window.Stripe !== 'function') {
            this.error = 'The payment form could not load. Check your connection and refresh the page.';
            return;
        }
        this.stripe = window.Stripe(config.publishableKey);
        this.elements = this.stripe.elements({
            clientSecret: config.clientSecret,
            appearance: {
                theme: 'stripe',
                variables: { colorPrimary: '#4169e1', borderRadius: '12px', fontFamily: '"Plus Jakarta Sans", system-ui, sans-serif' },
            },
        });
        const payment = this.elements.create('payment', { layout: 'tabs' });
        payment.on('ready', () => (this.ready = true));
        payment.mount(this.$refs.element);
    },
    async pay() {
        if (!this.stripe || this.paying) {
            return;
        }
        this.paying = true;
        this.error = '';
        const { error, paymentIntent } = await this.stripe.confirmPayment({
            elements: this.elements,
            confirmParams: { return_url: config.returnUrl },
            redirect: 'if_required',
        });
        if (error) {
            this.error = error.message;
            this.paying = false;
            return;
        }
        this.$refs.intentId.value = paymentIntent.id;
        this.$refs.confirmForm.submit();
    },
}));

Alpine.start();
