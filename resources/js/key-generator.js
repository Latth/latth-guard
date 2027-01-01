/** Anahtar üretme formu; bilet önizlemesi seçimlere göre değişir. */
export default ({ quantity, slots, days, prefix, account }) => ({
    quantity,
    slots,
    days,
    prefix,
    account,

    step(field, amount, max) {
        this[field] = Math.min(max, Math.max(1, (parseInt(this[field], 10) || 0) + amount));
    },
});
