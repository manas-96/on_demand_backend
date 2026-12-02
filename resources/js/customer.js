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
 * Address search: Google suggestions through our server, then the picked place's coordinates.
 * Fills hidden address_line / latitude / longitude fields. Also "use my current location".
 */
Alpine.data('addressSearch', (urls) => ({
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
    },
    reset() {
        this.set('', '', '');
        this.suggestions = [];
        this.open = false;
        this.error = '';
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
