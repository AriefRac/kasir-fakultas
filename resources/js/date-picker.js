/**
 * Kalender bergaya tema di atas <input type="date"> asli.
 *
 * Input asli tetap ada (tersembunyi) sehingga nilai Y-m-d, `required`, `min`/`max`,
 * dan event `change` bekerja seperti biasa. Minggu dimulai Senin, nama bulan Indonesia.
 */
const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

const pad = (n) => String(n).padStart(2, '0');
const toIso = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
const fromIso = (iso) => {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
    return match ? new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3])) : null;
};

import { placeFloating } from './floating';

export default () => ({
    dpOpen: false,
    dpValue: '',
    dpViewYear: 0,
    dpViewMonth: 0,
    dpFocus: '',
    dpDisabled: false,
    weekdays: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],

    init() {
        const input = this.$refs.native;
        this.sync();
        input.addEventListener('change', () => this.sync());
        input.addEventListener('invalid', () => this.$refs.button.focus());
        new MutationObserver(() => this.sync()).observe(input, { attributes: true, attributeFilter: ['disabled', 'value', 'min', 'max'] });
    },

    sync() {
        const input = this.$refs.native;
        this.dpValue = input.value;
        this.dpDisabled = input.disabled;
    },

    get label() {
        const date = fromIso(this.dpValue);
        return date ? `${date.getDate()} ${MONTHS_SHORT[date.getMonth()]} ${date.getFullYear()}` : '';
    },

    get monthLabel() {
        return `${MONTHS[this.dpViewMonth]} ${this.dpViewYear}`;
    },

    /** 6 minggu × 7 hari, termasuk hari dari bulan sebelum/sesudah. */
    get days() {
        const first = new Date(this.dpViewYear, this.dpViewMonth, 1);
        const offset = (first.getDay() + 6) % 7;
        const today = toIso(new Date());
        return Array.from({ length: 42 }, (_, i) => {
            const date = new Date(this.dpViewYear, this.dpViewMonth, 1 - offset + i);
            const iso = toIso(date);
            return {
                iso,
                day: date.getDate(),
                inMonth: date.getMonth() === this.dpViewMonth,
                isToday: iso === today,
                isSelected: iso === this.dpValue,
                isDisabled: !this.allowed(iso),
                label: `${date.getDate()} ${MONTHS[date.getMonth()]} ${date.getFullYear()}`,
            };
        });
    },

    allowed(iso) {
        const { min, max } = this.$refs.native;
        return !(min && iso < min) && !(max && iso > max);
    },

    toggle() {
        this.dpOpen ? this.close() : this.show();
    },

    show() {
        if (this.dpDisabled) {
            return;
        }
        this.sync();
        const base = fromIso(this.dpValue) || new Date();
        this.dpViewYear = base.getFullYear();
        this.dpViewMonth = base.getMonth();
        this.dpFocus = toIso(base);
        this.dpOpen = true;
        this.$nextTick(() => {
            this.release = placeFloating(this.$refs.button, this.$refs.panel, () => this.close(false));
            this.focusDay();
        });
    },

    close(refocus = true) {
        this.dpOpen = false;
        this.release?.();
        this.release = null;
        if (refocus) {
            this.$refs.button.focus();
        }
    },

    shiftMonth(step) {
        const date = new Date(this.dpViewYear, this.dpViewMonth + step, 1);
        this.dpViewYear = date.getFullYear();
        this.dpViewMonth = date.getMonth();
    },

    /** Navigasi keyboard di grid: panah ±1/±7 hari, PageUp/PageDown ±1 bulan. */
    moveFocus(days, months = 0) {
        const current = fromIso(this.dpFocus) || new Date();
        const next = new Date(current.getFullYear(), current.getMonth() + months, current.getDate() + days);
        this.dpFocus = toIso(next);
        this.dpViewYear = next.getFullYear();
        this.dpViewMonth = next.getMonth();
        this.$nextTick(() => this.focusDay());
    },

    focusDay() {
        this.$refs.grid?.querySelector(`[data-iso="${this.dpFocus}"]`)?.focus();
    },

    pick(iso) {
        if (!this.allowed(iso)) {
            return;
        }
        this.write(iso);
        this.close();
    },

    pickToday() {
        this.pick(toIso(new Date()));
    },

    clear() {
        this.write('');
        this.close();
    },

    write(iso) {
        const input = this.$refs.native;
        input.value = iso;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        this.dpValue = iso;
    },
});
