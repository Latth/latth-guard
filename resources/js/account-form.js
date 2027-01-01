/** Hesap formu: Steam'de oyun arama, kapak önizleme, posta kutusu seçimi ve QR'dan 2FA gizli anahtarı okuma. */
export default ({ searchUrl, title, appId, cover, mailbox, secret }) => ({
    title,
    appId,
    cover,
    mailbox,
    secret,
    results: [],
    qrStatus: '',
    request: null,
    filledCover: '',

    get preview() {
        return this.cover || (this.appId ? `https://cdn.cloudflare.steamstatic.com/steam/apps/${encodeURIComponent(this.appId)}/library_600x900_2x.jpg` : '');
    },

    async search() {
        this.request?.abort();
        this.results = [];

        if (this.title.trim().length < 2) return;

        this.request = new AbortController();

        try {
            const response = await fetch(`${searchUrl}?term=${encodeURIComponent(this.title)}`, { signal: this.request.signal });
            this.results = ((await response.json()).items ?? []).slice(0, 6);
        } catch {
            // Arama isteğe bağlıdır; ad elle yazılabilir
        }
    },

    choose(game) {
        this.title = game.name;
        this.appId = String(game.id);
        this.results = [];

        // Önceki oyun için kendiliğinden yazılmış adres kalmasın
        if (this.cover === this.filledCover) this.cover = '';
        this.filledCover = '';

        // Bilinen adreste kapağı olmayan yeni oyunlarda Steam'in verdiği adres yazılır
        const image = new Image();
        image.onerror = () => {
            if (this.appId === String(game.id) && !this.cover && game.cover) this.cover = this.filledCover = game.cover;
        };
        image.src = this.preview;
    },

    async readQr(event, messages) {
        const file = event.target.files[0];
        event.target.value = '';
        if (!file) return;

        this.qrStatus = messages.failed;

        try {
            const { default: jsQR } = await import('jsqr');
            const bitmap = await createImageBitmap(file);
            const canvas = Object.assign(document.createElement('canvas'), { width: bitmap.width, height: bitmap.height });
            const context = canvas.getContext('2d');
            context.drawImage(bitmap, 0, 0);
            const image = context.getImageData(0, 0, canvas.width, canvas.height);
            const text = jsQR(image.data, image.width, image.height)?.data;

            if (!text) return;

            this.secret = text.startsWith('otpauth://') ? (new URL(text).searchParams.get('secret') ?? '') : text;
            this.qrStatus = this.secret ? messages.done : messages.failed;
        } catch {
            // qrStatus zaten hata mesajını gösteriyor
        }
    },
});
