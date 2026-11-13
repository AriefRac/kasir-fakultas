import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import pos from './pos';

Alpine.plugin(focus);

/**
 * Penjaga navigasi: saat keranjang kasir berisi, klik menu membuka modal
 * "Keluar dari kasir?" lebih dulu (design.md "Aturan transaksi berjalan").
 */
Alpine.store('navGuard', {
    dirty: false,
    pendingHref: null,
    pendingForm: null,
    intercept(event) {
        if (!this.dirty) {
            return;
        }
        event.preventDefault();
        const link = event.currentTarget;
        this.pendingHref = link.tagName === 'A' ? link.href : null;
        this.pendingForm = link.tagName === 'BUTTON' ? link.form : null;
        window.dispatchEvent(new CustomEvent('nav-guard-open'));
    },
    proceed() {
        this.dirty = false;
        if (this.pendingForm) {
            this.pendingForm.submit();
        } else if (this.pendingHref) {
            window.location.href = this.pendingHref;
        }
    },
});

Alpine.data('sidebar', () => ({
    collapsed: false,
    mobileOpen: false,
    menuQuery: '',
    menuLabels: [],
    init() {
        try {
            this.collapsed = window.localStorage.getItem('sidebar-collapsed') === '1';
        } catch (e) {
            this.collapsed = false;
        }
        window.addEventListener('keydown', (event) => {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                this.focusMenuSearch();
            } else if (event.key === 'Escape' && this.mobileOpen) {
                this.mobileOpen = false;
            }
        });
    },
    matchesMenu(label) {
        const query = this.menuQuery.trim().toLowerCase();
        return query === '' || label.toLowerCase().includes(query);
    },
    get hasMenuMatch() {
        return this.menuLabels.length === 0 || this.menuLabels.some((label) => this.matchesMenu(label));
    },
    focusMenuSearch() {
        if (window.matchMedia('(max-width: 1023px)').matches) {
            this.mobileOpen = true;
        } else if (this.collapsed) {
            this.toggle();
        }
        this.$nextTick(() => this.$refs.menuSearch?.focus());
    },
    toggle() {
        this.collapsed = !this.collapsed;
        try {
            window.localStorage.setItem('sidebar-collapsed', this.collapsed ? '1' : '0');
        } catch (e) {
            // penyimpanan tidak tersedia, abaikan
        }
    },
}));

/** Input rupiah: tampil "16.600", nilai terkirim angka polos. */
Alpine.data('moneyInput', (initial = '') => ({
    raw: initial === null || initial === undefined ? '' : String(initial).replace(/[^0-9-]/g, ''),
    get display() {
        if (this.raw === '' || this.raw === '-') {
            return this.raw;
        }
        const negative = this.raw.startsWith('-');
        const digits = this.raw.replace(/[^0-9]/g, '');
        return (negative ? '-' : '') + Number(digits).toLocaleString('id-ID');
    },
    update(event) {
        this.raw = event.target.value.replace(/[^0-9-]/g, '').replace(/(?!^)-/g, '');
        event.target.value = this.display;
    },
}));

Alpine.data('pos', pos);

window.Alpine = Alpine;
Alpine.start();
