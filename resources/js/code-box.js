import { copyText } from './copy';

/** Müşterinin giriş kodu kutusu: kodu ister, gösterir ve yeni kod hakkına kadar sayar. */
export default ({ url, form, wait, left, messages }) => ({
    code: '',
    error: '',
    loading: false,
    copied: false,
    left, // kalan kod sayısı; sınır yoksa null
    readyAt: Date.now() + wait * 1000,
    now: Date.now(),

    init() {
        setInterval(() => (this.now = Date.now()), 1000);
    },

    get remaining() {
        return Math.max(0, Math.ceil((this.readyAt - this.now) / 1000));
    },

    get timer() {
        const pad = (value) => String(value).padStart(2, '0');
        const seconds = this.remaining;

        return [seconds / 3600, (seconds / 60) % 60, seconds % 60].map((part) => pad(Math.floor(part))).join(':');
    },

    async getCode() {
        this.loading = true;
        this.error = '';

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify(form),
            });
            const data = await response.json().catch(() => ({}));

            if (response.ok) {
                this.code = data.code;
                this.left = data.codes_left;
            } else if (response.status === 419) {
                this.error = messages.expired;
            } else {
                this.error = data.error || (response.status === 429 ? messages.tooMany : messages.failed);
            }

            if (data.remaining_seconds) {
                this.now = Date.now();
                this.readyAt = this.now + data.remaining_seconds * 1000;
            }
        } catch {
            this.error = messages.failed;
        }

        this.loading = false;
    },

    async copy() {
        this.copied = await copyText(this.code);
        setTimeout(() => (this.copied = false), 1800);
    },
});
