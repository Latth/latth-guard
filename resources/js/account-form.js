/**
 * Hesap formu: Steam'de oyun arama, kapak önizleme, posta kutusu seçimi ve QR'dan 2FA gizli anahtarı okuma.
 * main ve linked, formdaki iki girişin alanlarıdır.
 */
export default ({ searchUrl, loginUrl, title, appId, cover, main, linked, hasLinked, services, ambiguous, mailboxes }) => ({
    title,
    appId,
    cover,
    main,
    linked,
    hasLinked,
    services, // kodu e-postadan okunabilen platformlar
    ambiguous, // kodu hesap çalmaya da yarayabilen platformlar
    suggestion: '',
    results: [],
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
        this.suggestLogin(this.appId);
    },

    /** Steam oyun için ek bir hesap gerektiğini yazıyorsa ikinci girişi açar. */
    async suggestLogin(appId) {
        // Önceki oyun için kendiliğinden açılmış bölüm kalmasın
        if (this.suggestion && !this.linked.username) this.hasLinked = false;
        this.suggestion = '';

        try {
            const { platform } = await (await fetch(`${loginUrl}?app=${appId}`)).json();

            if (!platform || this.appId !== appId || this.linked.username || services[this.main.platform] !== 'steam') return;

            this.linked.platform = this.suggestion = platform;
            this.hasLinked = true;
        } catch {
            // Öneri isteğe bağlıdır; ikinci giriş elle açılabilir
        }
    },

    /** Giriş e-postası kayıtlı bir kutuysa kod da oraya geliyordur. */
    matchMailbox(login) {
        login.mailbox ||= Object.keys(mailboxes).find((id) => mailboxes[id] === login.username.trim().toLowerCase()) ?? '';
    },

    async readQr(event, login, messages) {
        const file = event.target.files[0];
        event.target.value = '';
        if (!file) return;

        login.qrStatus = messages.failed;

        try {
            const { default: jsQR } = await import('jsqr');
            const bitmap = await createImageBitmap(file);
            const canvas = Object.assign(document.createElement('canvas'), { width: bitmap.width, height: bitmap.height });
            const context = canvas.getContext('2d');
            context.drawImage(bitmap, 0, 0);
            const image = context.getImageData(0, 0, canvas.width, canvas.height);
            const text = jsQR(image.data, image.width, image.height)?.data;

            if (!text) return;

            login.secret = text.startsWith('otpauth://') ? (new URL(text).searchParams.get('secret') ?? '') : text;
            login.qrStatus = login.secret ? messages.done : messages.failed;
        } catch {
            // qrStatus zaten hata mesajını gösteriyor
        }
    },
});
