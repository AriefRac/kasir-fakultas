/**
 * Layar kasir (SCR-13/14). Keranjang hidup di browser sampai LUNAS (FR-POS-06);
 * harga, stok, dan total tetap dihitung ulang server saat Bayar dan konfirmasi.
 */
const rupiah = (value) => 'Rp' + Number(value || 0).toLocaleString('id-ID');
const digitsOnly = (value) => String(value ?? '').replace(/[^0-9]/g, '');

export default (config) => ({
    products: config.products,
    showcases: config.showcases,
    referenceDigits: config.referenceDigits,
    allowNegative: config.allowNegative,
    routes: config.routes,

    search: '',
    filter: 'all',
    cart: [],
    picker: null,
    checkout: null,
    payments: [],
    errors: [],
    fieldErrors: {},
    busy: false,
    cancelOpen: false,
    cancelReason: '',
    duplicateNeeded: false,
    adminLogin: '',
    adminPassword: '',
    notice: config.notice || '',
    invalidField: null,
    cancelError: '',

    init() {
        if (config.openCheckout) {
            this.startPayment(config.openCheckout);
        }
        this.$watch('cart', () => this.syncGuard());
        this.$watch('checkout', () => this.syncGuard());
        window.addEventListener('beforeunload', (event) => {
            if (this.checkout) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    },

    rupiah,

    syncGuard() {
        Alpine.store('navGuard').dirty = this.cart.length > 0 && !this.checkout;
    },

    get filtered() {
        const term = this.search.trim().toLowerCase();
        return this.products.filter((product) => {
            const matchesTerm = term === '' || product.name.toLowerCase().includes(term) || product.code.toLowerCase().includes(term);
            const matchesFilter = this.filter === 'all' || product.placements.some((p) => String(p.showcase_id) === String(this.filter));
            return matchesTerm && matchesFilter;
        });
    },

    priceRange(product) {
        const prices = product.placements.map((p) => p.price);
        const min = Math.min(...prices);
        const max = Math.max(...prices);
        return min === max ? rupiah(min) : rupiah(min) + '–' + Number(max).toLocaleString('id-ID');
    },

    totalStock(product) {
        return product.placements.reduce((sum, p) => sum + p.stock, 0);
    },

    tap(product) {
        if (product.placements.length === 1) {
            this.add(product, product.placements[0]);
            return;
        }
        if (this.filter !== 'all') {
            const placement = product.placements.find((p) => String(p.showcase_id) === String(this.filter));
            if (placement) {
                this.add(product, placement);
                return;
            }
        }
        this.picker = product;
    },

    searchEnter() {
        if (this.filtered.length === 1) {
            this.tap(this.filtered[0]);
            this.search = '';
        }
    },

    qtyInCart(placementId) {
        const line = this.cart.find((l) => l.placement_id === placementId);
        return line ? line.qty : 0;
    },

    add(product, placement) {
        this.errors = [];
        this.invalidField = null;
        const line = this.cart.find((l) => l.placement_id === placement.id);
        const nextQty = (line ? line.qty : 0) + 1;
        if (!this.allowNegative && nextQty > placement.stock) {
            this.errors = [`Stok ${product.name} di ${placement.showcase_name} tinggal ${placement.stock}.`];
            this.picker = null;
            return;
        }
        if (line) {
            line.qty = nextQty;
        } else {
            this.cart.push({
                placement_id: placement.id,
                product_name: product.name,
                showcase_name: placement.showcase_name,
                is_cold: placement.is_cold,
                price: placement.price,
                stock: placement.stock,
                qty: 1,
            });
        }
        this.picker = null;
    },

    increment(line) {
        this.errors = [];
        if (!this.allowNegative && line.qty + 1 > line.stock) {
            this.errors = [`Stok ${line.product_name} di ${line.showcase_name} tinggal ${line.stock}.`];
            return;
        }
        line.qty++;
    },

    decrement(line) {
        if (line.qty > 1) {
            line.qty--;
        } else {
            this.remove(line);
        }
    },

    remove(line) {
        this.cart = this.cart.filter((l) => l !== line);
    },

    clear() {
        this.cart = [];
        this.errors = [];
    },

    get cartTotal() {
        return this.cart.reduce((sum, line) => sum + line.price * line.qty, 0);
    },

    get cartCount() {
        return this.cart.reduce((sum, line) => sum + line.qty, 0);
    },

    async request(url, body) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(body),
        });
        let data = {};
        try {
            data = await response.json();
        } catch (e) {
            data = {};
        }
        return { ok: response.ok, status: response.status, data };
    },

    showErrors(result) {
        this.fieldErrors = result.data.errors || {};
        const messages = Object.values(this.fieldErrors).flat();
        this.errors = messages.length ? messages : [result.data.message || 'Terjadi kesalahan. Coba lagi.'];
    },

    /**
     * Tombol tidak dinonaktifkan: jika ada isian yang kurang, arahkan fokus ke kolom itu
     * dan tampilkan pesan, tanpa memproses aksi.
     */
    focusField(id, message) {
        this.invalidField = id;
        if (message) {
            this.errors = [message];
        }
        this.$nextTick(() => {
            const el = document.getElementById(id);
            if (el) {
                el.scrollIntoView({ block: 'center', behavior: 'smooth' });
                el.focus({ preventScroll: true });
            }
        });
    },

    clearInvalid(id) {
        if (this.invalidField === id) {
            this.invalidField = null;
            this.errors = [];
        }
    },

    async pay() {
        if (this.busy) {
            return;
        }
        if (!this.cart.length) {
            this.focusField('pos-search', 'Keranjang masih kosong. Cari dan tambahkan barang dulu.');
            return;
        }
        this.busy = true;
        this.errors = [];
        const result = await this.request(this.routes.open, {
            items: this.cart.map((l) => ({ placement_id: l.placement_id, qty: l.qty })),
        });
        this.busy = false;
        if (result.status === 409) {
            this.errors = [result.data.message];
            window.location.reload();
            return;
        }
        if (!result.ok) {
            this.showErrors(result);
            return;
        }
        this.startPayment(result.data.checkout);
    },

    startPayment(checkout) {
        this.checkout = checkout;
        this.payments = [{ amount: String(checkout.total), reference_number: '' }];
        this.errors = [];
        this.fieldErrors = {};
        this.duplicateNeeded = false;
        this.$nextTick(() => document.getElementById('payment-reference-0')?.focus());
    },

    formatAmount(payment) {
        const digits = digitsOnly(payment.amount);
        return digits === '' ? '' : Number(digits).toLocaleString('id-ID');
    },

    setAmount(payment, event) {
        payment.amount = digitsOnly(event.target.value);
        event.target.value = this.formatAmount(payment);
        this.clearInvalid(event.target.id);
    },

    setReference(payment, event) {
        payment.reference_number = digitsOnly(event.target.value).slice(0, this.referenceDigits);
        event.target.value = payment.reference_number;
        if (payment.reference_number.length === this.referenceDigits) {
            this.clearInvalid(event.target.id);
        }
    },

    get paidSum() {
        return this.payments.reduce((sum, p) => sum + Number(digitsOnly(p.amount) || 0), 0);
    },

    get remaining() {
        return this.checkout ? this.checkout.total - this.paidSum : 0;
    },

    addPayment() {
        this.payments.push({ amount: String(Math.max(this.remaining, 0)), reference_number: '' });
        this.$nextTick(() => document.getElementById('payment-reference-' + (this.payments.length - 1))?.focus());
    },

    removePayment(index) {
        this.payments.splice(index, 1);
    },

    get canConfirm() {
        return this.checkout
            && this.remaining <= 0
            && this.payments.every((p) => digitsOnly(p.reference_number).length === this.referenceDigits && Number(digitsOnly(p.amount)) > 0)
            && (!this.duplicateNeeded || (this.adminLogin && this.adminPassword));
    },

    /**
     * Kolom pertama yang belum lengkap di layar pembayaran, atau null jika siap.
     *
     * @returns {{id: string, message: string}|null}
     */
    firstMissing() {
        for (let i = 0; i < this.payments.length; i++) {
            const p = this.payments[i];
            if (Number(digitsOnly(p.amount)) <= 0) {
                return { id: 'payment-amount-' + i, message: 'Isi nominal pembayaran yang masuk.' };
            }
            if (digitsOnly(p.reference_number).length !== this.referenceDigits) {
                return { id: 'payment-reference-' + i, message: `Isi no. referensi ${this.referenceDigits} digit.` };
            }
        }
        if (this.remaining > 0) {
            return { id: 'add-payment', message: 'Pembayaran kurang ' + rupiah(this.remaining) + '. Tambahkan pembayaran kedua untuk sisanya.' };
        }
        if (this.duplicateNeeded && !this.adminLogin) {
            return { id: 'admin-login', message: 'Minta Admin mengisi username untuk mengizinkan no. referensi ganda.' };
        }
        if (this.duplicateNeeded && !this.adminPassword) {
            return { id: 'admin-password', message: 'Minta Admin mengisi password untuk mengizinkan no. referensi ganda.' };
        }

        return null;
    },

    async confirm() {
        if (this.busy) {
            return;
        }
        const missing = this.firstMissing();
        if (missing) {
            this.focusField(missing.id, missing.message);
            return;
        }
        this.invalidField = null;
        this.busy = true;
        const body = {
            payments: this.payments.map((p) => ({ amount: Number(digitsOnly(p.amount)), reference_number: p.reference_number })),
        };
        if (this.duplicateNeeded) {
            body.admin_login = this.adminLogin;
            body.admin_password = this.adminPassword;
        }
        const result = await this.request(this.routes.confirm.replace('__ID__', this.checkout.id), body);
        this.busy = false;
        if (!result.ok) {
            this.showErrors(result);
            if (this.fieldErrors.duplicate_reference) {
                this.duplicateNeeded = true;
            }
            return;
        }
        this.checkout = null;
        this.cart = [];
        Alpine.store('navGuard').dirty = false;
        window.location.href = result.data.redirect;
    },

    openCancel() {
        this.cancelReason = '';
        this.cancelError = '';
        this.cancelOpen = true;
    },

    async cancel() {
        if (this.busy) {
            return;
        }
        if (this.cancelReason.trim() === '') {
            this.cancelError = 'Alasan pembatalan wajib diisi.';
            this.$nextTick(() => document.getElementById('cancel-reason')?.focus());
            return;
        }
        this.cancelError = '';
        this.busy = true;
        const reference = this.payments.map((p) => p.reference_number).filter(Boolean).join(', ');
        const result = await this.request(this.routes.cancel.replace('__ID__', this.checkout.id), {
            reason: this.cancelReason,
            reference_number: reference,
        });
        this.busy = false;
        if (!result.ok) {
            this.showErrors(result);
            return;
        }
        this.cancelOpen = false;
        this.checkout = null;
        this.cart = [];
        this.payments = [];
        this.notice = 'Transaksi dibatalkan dan dicatat di audit log.';
    },
});
