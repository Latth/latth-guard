import Alpine from 'alpinejs';
import accountForm from './account-form';
import codeBox from './code-box';
import keyGenerator from './key-generator';
import microsoftMailbox from './microsoft-mailbox';
import slideshow from './slideshow';
import { copyText } from './copy';

Alpine.data('accountForm', accountForm);
Alpine.data('codeBox', codeBox);
Alpine.data('keyGenerator', keyGenerator);
Alpine.data('microsoftMailbox', microsoftMailbox);
Alpine.data('slideshow', slideshow);
Alpine.start();

// Sayfalarda satır içi JavaScript yoktur; davranışlar data-* öznitelikleriyle bağlanır.

// <button data-copy="metin" data-copied="Kopyalandı">
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy]');

    if (!button || !(await copyText(button.dataset.copy))) return;

    button.classList.add('is-copied');
    const label = button.querySelector('[data-copy-label]');
    const previous = label?.textContent;
    if (label) label.textContent = button.dataset.copied;

    setTimeout(() => {
        button.classList.remove('is-copied');
        if (label) label.textContent = previous;
    }, 1800);
});

// <form data-confirm="Silinsin mi?">, <form data-once>: çift tıklamada iki kez gönderilmez
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
    }

    if (form.hasAttribute('data-once')) {
        setTimeout(() => form.querySelectorAll('button[type=submit]').forEach((button) => (button.disabled = true)));
    }
});

window.addEventListener('pageshow', (event) => {
    if (event.persisted) document.querySelectorAll('form[data-once] button[type=submit]').forEach((button) => (button.disabled = false));
});

// <select data-autosubmit>: seçim değişince form gönderilir
document.addEventListener('change', (event) => {
    if (event.target.matches('[data-autosubmit]')) event.target.form.requestSubmit();
});

// <input type="file" data-preview="#alan">: seçilen resim kaydetmeden önce alanda görünür
document.addEventListener('change', (event) => {
    const [file] = (event.target.matches('[data-preview]') && event.target.files) || [];
    if (!file) return;

    const image = new Image();
    image.className = 'size-full object-cover';
    image.onload = () => URL.revokeObjectURL(image.src);
    image.src = URL.createObjectURL(file);
    document.querySelector(event.target.dataset.preview).replaceChildren(image);
});

// <input data-filter="#liste">: listedeki [data-filter-text] öğelerini süzer
document.addEventListener('input', (event) => {
    const input = event.target.closest('[data-filter]');
    if (!input) return;

    const list = document.querySelector(input.dataset.filter);
    const term = input.value.trim().toLocaleLowerCase();
    let visible = 0;

    list.querySelectorAll('[data-filter-text]').forEach((item) => {
        item.hidden = !item.dataset.filterText.toLocaleLowerCase().includes(term);
        if (!item.hidden) visible++;
    });

    const empty = document.querySelector(`${input.dataset.filter}-empty`);
    if (empty) empty.hidden = visible > 0;
});

// Kapak yüklenmezse sıradaki yedeğe geçer (data-fallback="adres adres"), o da yoksa alttaki yazılı kapak görünür
function useFallbackCover(image) {
    const [fallback, ...others] = (image.dataset.fallback || '').split(' ');

    if (fallback) {
        image.dataset.fallback = others.join(' ');
        image.src = fallback;
    } else {
        image.remove();
    }
}

document.addEventListener('error', (event) => event.target.matches?.('img[data-cover]') && useFallbackCover(event.target), true);
document.querySelectorAll('img[data-cover]').forEach((image) => image.complete && image.naturalWidth === 0 && image.src && useFallbackCover(image));

// Tema ayarında ya da ziyaretçinin cihazında hareket kapalıysa video kapaklar ilk karede durur
if (document.documentElement.dataset.motion === 'off' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.querySelectorAll('video[autoplay]').forEach((video) => {
        video.autoplay = false;
        video.pause();
    });
}

// <details data-popover>: dışına tıklanınca ya da Esc ile kapanır
function closePopovers(except) {
    document.querySelectorAll('details[data-popover][open]').forEach((popover) => popover !== except && (popover.open = false));
}

document.addEventListener('click', (event) => closePopovers(event.target.closest('details[data-popover]')));
document.addEventListener('keydown', (event) => event.key === 'Escape' && closePopovers());

// Mobil menü
document.querySelectorAll('[data-menu-toggle]').forEach((button) =>
    button.addEventListener('click', () => {
        const menu = document.getElementById(button.getAttribute('aria-controls'));
        const open = menu.classList.toggle('is-open');
        document.querySelectorAll('[data-menu-toggle]').forEach((toggle) => toggle.setAttribute('aria-expanded', open));
    }),
);
