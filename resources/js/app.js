import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import pos from './pos';
import selectMenu from './select-menu';
import datePicker from './date-picker';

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
    openGroups: [],
    isTablet: false,
    isDesktop: true,
    init() {
        const tablet = window.matchMedia('(min-width: 768px) and (max-width: 1023.98px)');
        const desktop = window.matchMedia('(min-width: 1024px)');
        const syncViewport = () => {
            this.isTablet = tablet.matches;
            this.isDesktop = desktop.matches;
        };
        syncViewport();
        tablet.addEventListener('change', syncViewport);
        desktop.addEventListener('change', syncViewport);

        try {
            this.collapsed = window.localStorage.getItem('sidebar-collapsed') === '1';
            const storedGroups = JSON.parse(window.localStorage.getItem('sidebar-open-groups') || '[]');
            this.openGroups = Array.isArray(storedGroups) ? storedGroups : [];
        } catch (e) {
            this.collapsed = false;
            this.openGroups = [];
        }
        window.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && this.mobileOpen) {
                this.mobileOpen = false;
            }
        });
    },
    /** Sidebar tampil sebagai kolom ikon: selalu di tablet, di desktop bila dikecilkan, tidak pernah di HP. */
    get rail() {
        return this.isTablet || (this.isDesktop && this.collapsed);
    },
    matchesMenu(label) {
        const query = this.menuQuery.trim().toLowerCase();
        return query === '' || label.toLowerCase().includes(query);
    },
    get hasMenuMatch() {
        return this.menuLabels.length === 0 || this.menuLabels.some((label) => this.matchesMenu(label));
    },
    /** Grup menu dropdown: terbuka jika dibuka pengguna, sedang mencari, atau sidebar mode ikon. */
    isGroupOpen(group) {
        return this.openGroups.includes(group) || this.menuQuery.trim() !== '' || this.rail;
    },
    toggleGroup(group) {
        this.openGroups = this.openGroups.includes(group)
            ? this.openGroups.filter((name) => name !== group)
            : [...this.openGroups, group];
        try {
            window.localStorage.setItem('sidebar-open-groups', JSON.stringify(this.openGroups));
        } catch (e) {
            // penyimpanan tidak tersedia, abaikan
        }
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
Alpine.data('selectMenu', selectMenu);
Alpine.data('datePicker', datePicker);

window.Alpine = Alpine;
Alpine.start();
