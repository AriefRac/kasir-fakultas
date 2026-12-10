/**
 * Dropdown bergaya tema di atas <select> asli.
 *
 * <select> tetap ada (tersembunyi, di bawah tombol) sehingga nilai form, `required`,
 * `old()`, `x-model`, dan event `change` bekerja seperti biasa. Komponen ini hanya
 * menampilkan tombol + daftar pilihan, lalu menulis pilihan kembali ke <select>.
 * Opsi dan status disabled dibaca ulang lewat MutationObserver (opsi dinamis x-for).
 */
import { placeFloating } from './floating';

export default () => ({
    smOpen: false,
    smItems: [],
    smValue: '',
    smActive: -1,
    smDisabled: false,

    init() {
        const select = this.$refs.native;
        this.sync();
        select.addEventListener('change', () => this.sync());
        select.addEventListener('invalid', () => this.$refs.button.focus());
        new MutationObserver(() => this.sync()).observe(select, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['disabled', 'selected'],
        });
    },

    sync() {
        const select = this.$refs.native;
        this.smItems = [...select.options].map((option) => ({
            value: option.value,
            label: option.textContent.trim(),
            disabled: option.disabled,
        }));
        this.smValue = select.value;
        this.smDisabled = select.disabled;
    },

    get selectedLabel() {
        const option = this.smItems.find((item) => item.value === this.smValue);
        return option ? option.label : '';
    },

    get isPlaceholder() {
        return this.smValue === '';
    },

    toggle() {
        this.smOpen ? this.close() : this.show();
    },

    show() {
        if (this.smDisabled) {
            return;
        }
        this.sync();
        this.smOpen = true;
        this.smActive = Math.max(0, this.smItems.findIndex((item) => item.value === this.smValue));
        this.$nextTick(() => {
            this.release = placeFloating(this.$refs.button, this.$refs.list, () => this.close(false));
            this.$refs.list.focus();
            this.scrollActive();
        });
    },

    close(refocus = true) {
        this.smOpen = false;
        this.release?.();
        this.release = null;
        if (refocus) {
            this.$refs.button.focus();
        }
    },

    choose(index) {
        const option = this.smItems[index];
        if (!option || option.disabled) {
            return;
        }
        const select = this.$refs.native;
        select.value = option.value;
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));
        this.smValue = option.value;
        this.close();
    },

    move(step) {
        if (!this.smOpen) {
            this.show();
            return;
        }
        const count = this.smItems.length;
        for (let i = 1; i <= count; i++) {
            const next = (this.smActive + step * i + count) % count;
            if (!this.smItems[next].disabled) {
                this.smActive = next;
                break;
            }
        }
        this.scrollActive();
    },

    edge(toEnd) {
        this.smActive = toEnd ? this.smItems.length - 1 : 0;
        this.scrollActive();
    },

    scrollActive() {
        this.$nextTick(() => {
            const item = this.$refs.list?.querySelectorAll('[role="option"]')[this.smActive];
            item?.scrollIntoView({ block: 'nearest' });
        });
    },

    optionId(index) {
        return `${this.$refs.native.id || 'select'}-opt-${index}`;
    },
});
