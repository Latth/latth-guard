/** Posta kutusu sayfasındaki "Microsoft ile bağlan" adımı: kodu gösterir ve mağaza onaylayana kadar sorar. */
export default ({ startUrl, checkUrl, address, messages }) => ({
    address,
    code: '',
    url: '',
    error: '',
    loading: false,

    async post(url) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
            },
        });
        const data = await response.json().catch(() => ({}));

        if (!response.ok) throw new Error(response.status === 502 ? data.error : messages.failed);

        return data;
    },

    async connect() {
        this.loading = true;
        this.error = '';

        try {
            const { code, url, interval, expires } = await this.post(startUrl);
            // Yalnızca https adresi bağlantı olarak gösterilir
            this.url = url.startsWith('https://') ? url : '';
            this.code = code;
            await this.wait(interval * 1000, Date.now() + expires * 1000);
        } catch (error) {
            this.error = error.message || messages.failed;
        }

        this.code = '';
        this.loading = false;
    },

    async wait(interval, end) {
        while (Date.now() < end) {
            await new Promise((resolve) => setTimeout(resolve, interval));
            const { status, address } = await this.post(checkUrl);

            if (status === 'connected') {
                this.address = address;
                return;
            }

            if (status !== 'pending') throw new Error(messages[status]);
        }

        throw new Error(messages.expired);
    },
});
