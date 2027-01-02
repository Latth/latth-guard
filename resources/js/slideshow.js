/** Kendiliğinden değişen geniş görseller. Ziyaretçi birini seçerse ya da cihazında hareketi kapattıysa değişmez. */
export default ({ count, auto }) => ({
    current: 0,
    timer: null,

    init() {
        if (!auto || count < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        // Sıradaki görsel, sayfa açıldıktan sonra arkada yüklenir
        setTimeout(() => this.load(1), 2500);
        this.timer = setInterval(() => document.hidden || this.show((this.current + 1) % count), 7000);
    },

    destroy() {
        clearInterval(this.timer);
    },

    pick(index) {
        clearInterval(this.timer);
        this.timer = null;
        this.show(index);
    },

    show(index) {
        this.load(index);
        this.current = index;
        if (this.timer) this.load((index + 1) % count);
    },

    load(index) {
        this.$root.querySelectorAll(`[data-slide="${index}"] img[data-src]`).forEach((image) => {
            image.src = image.dataset.src;
            delete image.dataset.src;
        });
    },
});
