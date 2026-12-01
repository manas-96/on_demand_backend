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

Alpine.start();
