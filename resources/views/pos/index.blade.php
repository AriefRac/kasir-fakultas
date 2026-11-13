<x-layouts.app title="Kasir" :bleed="true">
<div x-data="pos(@js($config))" class="flex min-h-[calc(100dvh-7rem)] flex-col overflow-hidden rounded-card bg-surface shadow-soft lg:h-full lg:min-h-0 lg:flex-row">

    {{-- Grid produk --}}
    <section class="min-w-0 flex-1 overflow-y-auto px-4 py-6 sm:px-6 lg:px-8" aria-labelledby="pos-title">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 id="pos-title" class="text-[30px] font-extrabold tracking-[-0.01em]">Kasir</h1>
                <p class="text-ink-2">{{ auth()->user()->name }} · {{ wib_date(now()) }}</p>
            </div>
            <div class="relative w-full sm:w-80">
                <label for="pos-search" class="sr-only">Cari barang</label>
                <x-lucide-search class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-ink-3" aria-hidden="true" />
                <input id="pos-search" type="search" x-model="search" @keydown.enter.prevent="searchEnter()" @input="clearInvalid('pos-search')" autofocus autocomplete="off"
                       placeholder="Cari nama atau kode barang" class="form-control h-12 pl-11" :aria-invalid="invalidField === 'pos-search'">
            </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2" role="group" aria-label="Filter showcase">
            <button type="button" @click="filter = 'all'" :aria-pressed="filter === 'all'"
                    :class="filter === 'all' ? 'bg-primary text-white' : 'border border-line-chip bg-surface text-ink'"
                    class="inline-flex h-11 items-center rounded-full px-5 text-[15px] font-bold">Semua</button>
            <template x-for="s in showcases" :key="s.id">
                <button type="button" @click="filter = s.id" :aria-pressed="filter === s.id"
                        :class="filter === s.id ? 'bg-primary text-white' : 'border border-line-chip bg-surface text-ink'"
                        class="inline-flex h-11 items-center gap-2 rounded-full px-5 text-[15px] font-bold">
                    <x-lucide-snowflake class="size-4" aria-hidden="true" x-show="s.is_cold" />
                    <span x-text="s.name"></span>
                </button>
            </template>
        </div>

        <template x-if="notice">
            <div class="mt-4 flex items-start gap-3 rounded-control border border-line bg-success-soft px-4 py-3 text-success" role="status">
                <x-lucide-check class="mt-0.5 size-[18px]" aria-hidden="true" />
                <p class="flex-1" x-text="notice"></p>
                <button type="button" class="font-bold" @click="notice = ''" aria-label="Tutup pesan"><x-lucide-x class="size-4" aria-hidden="true" /></button>
            </div>
        </template>

        <div class="mt-6 grid gap-4 [grid-template-columns:repeat(auto-fill,minmax(176px,1fr))]">
            <template x-for="product in filtered" :key="product.id">
                <button type="button" @click="tap(product)" class="group flex flex-col overflow-hidden rounded-card border border-line bg-surface text-left transition-colors duration-150 hover:border-primary-line">
                    <span class="flex aspect-[4/3] items-center justify-center bg-neutral-soft text-ink-3">
                        <x-lucide-image class="size-8" aria-hidden="true" />
                    </span>
                    <span class="flex flex-1 flex-col gap-1 p-3">
                        <span class="text-[16px] leading-snug font-bold" x-text="product.name"></span>
                        <template x-if="product.placements.length === 1">
                            <span class="flex items-center gap-1 text-[14px] font-bold text-ink-2">
                                <x-lucide-map-pin class="size-3.5" aria-hidden="true" />
                                <span x-text="product.placements[0].showcase_name"></span>
                                <span x-show="product.placements[0].is_cold" class="ml-1 inline-flex h-6 items-center gap-1 rounded-chip bg-cold-soft px-2 text-caption font-bold text-cold"><x-lucide-snowflake class="size-3.5" aria-hidden="true" />Dingin</span>
                            </span>
                        </template>
                        <template x-if="product.placements.length > 1">
                            <span class="inline-flex w-fit items-center gap-1 rounded-chip bg-primary-soft px-2 py-0.5 text-caption font-bold text-primary">
                                <span x-text="product.placements.length + ' showcase'"></span><x-lucide-chevron-right class="size-3.5" aria-hidden="true" />
                            </span>
                        </template>
                        <span class="text-caption" :class="totalStock(product) > 0 ? 'text-ink-3' : 'font-bold text-danger'" x-text="totalStock(product) > 0 ? 'Stok ' + totalStock(product) : 'Stok habis'"></span>
                        <span class="mt-auto flex items-center justify-between gap-2 pt-1">
                            <span class="text-[17px] font-extrabold" x-text="priceRange(product)"></span>
                            <span class="flex size-8 items-center justify-center rounded-control bg-primary text-white" aria-hidden="true"><x-lucide-plus class="size-4" /></span>
                        </span>
                    </span>
                </button>
            </template>
        </div>
        <template x-if="filtered.length === 0">
            <x-empty icon="search" title="Barang tidak ditemukan">Coba kata kunci lain. Barang yang belum terdaftar belum bisa dijual.</x-empty>
        </template>
    </section>

    {{-- Panel keranjang --}}
    <aside class="flex w-full shrink-0 flex-col border-t border-line bg-surface lg:w-[400px] lg:border-t-0 lg:border-l" aria-labelledby="cart-title">
        <div class="border-b border-line px-6 py-5">
            <h2 id="cart-title" class="text-[20px] font-extrabold">Keranjang</h2>
            <p class="text-caption text-ink-3">Transaksi berjalan · disimpan setelah pembayaran diterima</p>
        </div>

        <div class="flex-1 overflow-y-auto px-6">
            <template x-if="cart.length === 0">
                <x-empty icon="shopping-cart" title="Keranjang kosong">Ketuk barang di kiri untuk menambahkan.</x-empty>
            </template>
            <ul class="divide-y divide-line">
                <template x-for="line in cart" :key="line.placement_id">
                    <li class="py-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="flex flex-wrap items-center gap-2 text-[16px] font-bold">
                                    <span x-text="line.product_name"></span>
                                    <span x-show="line.is_cold" class="inline-flex h-6 items-center gap-1 rounded-chip bg-cold-soft px-2 text-caption font-bold text-cold"><x-lucide-snowflake class="size-3.5" aria-hidden="true" />Dingin</span>
                                </p>
                                <p class="text-caption text-ink-3"><span x-text="line.showcase_name"></span> · <span x-text="rupiah(line.price)"></span>/pcs</p>
                            </div>
                            <p class="shrink-0 text-[16px] font-extrabold" x-text="rupiah(line.price * line.qty)"></p>
                        </div>
                        <div class="mt-3 flex items-center justify-between">
                            <div class="flex items-center overflow-hidden rounded-control border border-line-chip">
                                <button type="button" @click="decrement(line)" class="flex size-11 items-center justify-center text-ink" :aria-label="'Kurangi ' + line.product_name"><x-lucide-minus class="size-4" aria-hidden="true" /></button>
                                <span class="w-12 text-center text-[16px] font-bold" x-text="line.qty" aria-live="polite"></span>
                                <button type="button" @click="increment(line)" class="flex size-11 items-center justify-center text-ink" :aria-label="'Tambah ' + line.product_name"><x-lucide-plus class="size-4" aria-hidden="true" /></button>
                            </div>
                            <button type="button" @click="remove(line)" class="flex size-11 items-center justify-center rounded-control bg-danger-soft text-danger" :aria-label="'Hapus ' + line.product_name"><x-lucide-trash-2 class="size-[18px]" aria-hidden="true" /></button>
                        </div>
                    </li>
                </template>
            </ul>
        </div>

        <div class="border-t border-line px-6 py-5">
            <template x-if="errors.length && !checkout">
                <div class="mb-3 rounded-control border border-danger-line bg-danger-tint px-3 py-2 text-[15px] text-danger" role="alert">
                    <template x-for="e in errors"><p x-text="e"></p></template>
                </div>
            </template>
            <div class="flex items-end justify-between">
                <span class="text-ink-2">Total <span class="text-caption" x-text="'(' + cartCount + ' barang)'"></span></span>
                <span class="text-[36px] leading-none font-extrabold" x-text="rupiah(cartTotal)"></span>
            </div>
            <div class="mt-4 flex gap-3">
                <x-button variant="secondary" size="xl" type="button" @click="clear()" x-bind:disabled="cart.length === 0" class="disabled:cursor-not-allowed disabled:opacity-50">Kosongkan</x-button>
                <button type="button" @click="pay()" :aria-busy="busy"
                        class="inline-flex h-[60px] flex-1 items-center justify-center gap-2 rounded-control bg-primary text-[17px] font-bold text-white hover:bg-primary-hover">
                    <x-lucide-qr-code class="size-5" aria-hidden="true" /> Bayar
                </button>
            </div>
        </div>
    </aside>

    {{-- Dialog pilih showcase --}}
    <div x-show="picker" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-overlay p-4" role="dialog" aria-modal="true" aria-labelledby="picker-title" @keydown.escape.window="picker = null">
        <div x-show="picker" x-transition.duration.150ms x-trap.noscroll="picker" @click.outside="picker = null" class="w-full max-w-[480px] rounded-panel bg-surface p-6 shadow-xl">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="picker-title" class="text-[20px] font-extrabold">Pilih showcase</h2>
                    <p class="text-ink-2" x-text="picker ? picker.name + ' ada di ' + picker.placements.length + ' showcase.' : ''"></p>
                </div>
                <button type="button" @click="picker = null" class="flex size-11 items-center justify-center rounded-control text-ink-2 hover:bg-page" aria-label="Tutup"><x-lucide-x class="size-5" aria-hidden="true" /></button>
            </div>
            <div class="mt-4 grid gap-3">
                <template x-for="p in (picker ? picker.placements : [])" :key="p.id">
                    <button type="button" @click="add(picker, p)" class="flex min-h-[72px] items-center justify-between gap-3 rounded-control border border-line-chip px-4 text-left hover:border-primary hover:bg-primary-soft">
                        <span class="flex items-center gap-3">
                            <span class="flex size-10 items-center justify-center rounded-control" :class="p.is_cold ? 'bg-cold-soft text-cold' : 'bg-neutral-soft text-ink-2'">
                                <x-lucide-snowflake class="size-5" aria-hidden="true" x-show="p.is_cold" />
                                <x-lucide-shelving-unit class="size-5" aria-hidden="true" x-show="!p.is_cold" />
                            </span>
                            <span>
                                <span class="flex items-center gap-2 font-bold"><span x-text="p.showcase_name"></span>
                                    <span x-show="p.is_cold" class="inline-flex h-6 items-center gap-1 rounded-chip bg-cold-soft px-2 text-caption font-bold text-cold"><x-lucide-snowflake class="size-3.5" aria-hidden="true" />Dingin</span>
                                </span>
                                <span class="text-caption" :class="p.stock > 0 ? 'text-ink-3' : 'font-bold text-danger'" x-text="p.stock > 0 ? 'Stok ' + p.stock : 'Stok habis'"></span>
                            </span>
                        </span>
                        <span class="text-[19px] font-extrabold" x-text="rupiah(p.price)"></span>
                    </button>
                </template>
            </div>
            <p class="mt-4 flex items-center gap-2 text-caption text-ink-3"><x-lucide-info class="size-4" aria-hidden="true" /> Barang dari kulkas biasanya masih terasa dingin.</p>
        </div>
    </div>

    {{-- Layar pembayaran: menutupi sidebar, tanpa tombol tutup (FR-POS-06) --}}
    <div x-show="checkout" x-cloak class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-overlay p-4" role="dialog" aria-modal="true" aria-labelledby="pay-title">
        <div x-show="checkout" x-transition.duration.150ms x-trap.noscroll="checkout && !cancelOpen" class="my-auto w-full max-w-[560px] rounded-panel bg-surface p-6 shadow-xl">
            <template x-if="checkout">
                <div>
                    <div class="flex items-center gap-2 text-ink-2"><x-lucide-qr-code class="size-5" aria-hidden="true" /><h2 id="pay-title" class="text-[18px] font-extrabold text-ink">Bayar dengan QRIS</h2></div>
                    <p class="mt-1 text-caption text-ink-3">Nomor transaksi dibuat setelah pembayaran diterima.</p>

                    <div class="mt-5 rounded-card bg-page px-5 py-4 text-center">
                        <p class="text-[15px] font-semibold text-ink-2">Sebutkan nominal ini ke pembeli</p>
                        <p class="text-[44px] leading-tight font-extrabold sm:text-nominal" x-text="rupiah(checkout.total)"></p>
                        <p class="text-caption text-ink-3">Pembeli scan QRIS cetak di meja kasir dan mengetik nominal yang tepat.</p>
                    </div>

                    <details class="mt-4 rounded-control border border-line px-4 py-2">
                        <summary class="cursor-pointer text-[15px] font-bold" x-text="checkout.items.length + ' baris barang'"></summary>
                        <ul class="mt-2 space-y-1 text-[15px]">
                            <template x-for="item in checkout.items" :key="item.placement_id">
                                <li class="flex justify-between gap-3"><span><span x-text="item.product_name + ' · ' + item.showcase_name + (item.is_cold ? ' (dingin)' : '')"></span> × <span x-text="item.qty"></span></span><span class="font-bold" x-text="rupiah(item.subtotal)"></span></li>
                            </template>
                        </ul>
                    </details>

                    <div class="mt-5 space-y-3">
                        <p class="text-[15px] text-ink-2">Periksa pembayaran di aplikasi merchant atau bukti bayar di HP pembeli, lalu isi nomor referensinya.</p>
                        <template x-for="(payment, index) in payments" :key="index">
                            <div class="grid grid-cols-[1fr_1fr_auto] items-end gap-3">
                                <div>
                                    <label :for="'payment-amount-' + index" class="form-label" x-text="index === 0 ? 'Nominal masuk' : 'Pembayaran ke-' + (index + 1)"></label>
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center font-bold text-ink-2">Rp</span>
                                        <input :id="'payment-amount-' + index" type="text" inputmode="numeric" class="form-control pl-11 font-bold" :value="formatAmount(payment)" @input="setAmount(payment, $event)" :aria-invalid="invalidField === 'payment-amount-' + index">
                                    </div>
                                </div>
                                <div>
                                    <label :for="'payment-reference-' + index" class="form-label">No. referensi</label>
                                    <input :id="'payment-reference-' + index" type="text" inputmode="numeric" class="form-control font-bold tracking-[0.15em]" :maxlength="referenceDigits"
                                           :placeholder="referenceDigits + ' digit'" :value="payment.reference_number" @input="setReference(payment, $event)" @keydown.enter.prevent="confirm()"
                                           :aria-invalid="invalidField === 'payment-reference-' + index">
                                </div>
                                <div>
                                    <button type="button" x-show="index > 0" @click="removePayment(index)" class="flex size-12 items-center justify-center rounded-control bg-danger-soft text-danger" aria-label="Hapus pembayaran"><x-lucide-trash-2 class="size-[18px]" aria-hidden="true" /></button>
                                </div>
                            </div>
                        </template>

                        <div x-show="remaining > 0" class="flex flex-wrap items-center justify-between gap-3 rounded-control border border-warning-line bg-warning-soft px-4 py-3 text-warning" role="status">
                            <span class="flex items-center gap-2 font-bold"><x-lucide-triangle-alert class="size-[18px]" aria-hidden="true" /> Kurang <span x-text="rupiah(remaining)"></span></span>
                            <x-button variant="soft" size="sm" type="button" icon="plus" id="add-payment" @click="addPayment(); clearInvalid('add-payment')">Tambah pembayaran</x-button>
                        </div>
                        <div x-show="remaining < 0" class="flex items-center gap-2 rounded-control border border-primary-line bg-primary-soft px-4 py-3 text-ink-2" role="status">
                            <x-lucide-info class="size-[18px]" aria-hidden="true" /> Lebih <b x-text="rupiah(-remaining)"></b>. Kelebihan dicatat dan Admin mentransfernya kembali ke pembeli.
                        </div>
                        <div x-show="remaining === 0" class="flex items-center gap-2 text-[15px] font-bold text-success" role="status">
                            <x-lucide-check class="size-[18px]" aria-hidden="true" /> Nominal pas.
                        </div>

                        <div x-show="duplicateNeeded" class="rounded-control border border-warning-line bg-warning-soft p-4">
                            <p class="font-bold text-warning">No. referensi sudah pernah dipakai</p>
                            <p class="mt-1 text-[15px] text-ink-2">Jika memang benar (kebetulan sama), minta Admin mengetik kredensialnya untuk mengizinkan. Tercatat di audit log.</p>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <div><label for="admin-login" class="form-label">Username Admin</label><input id="admin-login" type="text" x-model="adminLogin" @input="clearInvalid('admin-login')" :aria-invalid="invalidField === 'admin-login'" class="form-control" autocomplete="off"></div>
                                <div><label for="admin-password" class="form-label">Password Admin</label><input id="admin-password" type="password" x-model="adminPassword" @input="clearInvalid('admin-password')" :aria-invalid="invalidField === 'admin-password'" class="form-control" autocomplete="off"></div>
                            </div>
                        </div>

                        <template x-if="errors.length">
                            <div class="rounded-control border border-danger-line bg-danger-tint px-4 py-3 text-[15px] text-danger" role="alert">
                                <template x-for="e in errors"><p x-text="e"></p></template>
                            </div>
                        </template>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                        <x-button variant="danger" size="xl" type="button" @click="openCancel()">Batalkan transaksi</x-button>
                        <button type="button" @click="confirm()" :aria-busy="busy"
                                class="inline-flex h-[60px] flex-1 items-center justify-center gap-2 rounded-control bg-primary px-6 text-[17px] font-bold text-white hover:bg-primary-hover sm:flex-none">
                            <x-lucide-check class="size-5" aria-hidden="true" /> Pembayaran diterima
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Modal batalkan (jenis 3: bahaya + alasan wajib) --}}
    <div x-show="cancelOpen" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-overlay p-4" role="dialog" aria-modal="true" aria-labelledby="cancel-title">
        <div x-show="cancelOpen" x-transition.duration.150ms x-trap.noscroll="cancelOpen" @keydown.escape="cancelOpen = false" class="w-full max-w-[440px] rounded-panel bg-surface p-6 shadow-xl">
            <div class="flex items-start gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-control bg-danger-soft text-danger"><x-lucide-triangle-alert class="size-5" aria-hidden="true" /></span>
                <div>
                    <h2 id="cancel-title" class="text-[18px] font-extrabold">Batalkan transaksi <span x-text="checkout ? rupiah(checkout.total) : ''"></span>?</h2>
                    <p class="mt-1 text-[15px] text-ink-2">Keranjang direset dan transaksi tidak disimpan. Pembatalan dicatat di audit log beserta isi keranjang, total, dan no. referensi jika sudah diisi. Jika pembeli sudah membayar, jangan batalkan.</p>
                </div>
            </div>
            <div class="mt-4">
                <label for="cancel-reason" class="form-label">Alasan pembatalan</label>
                <textarea id="cancel-reason" x-model="cancelReason" @input="cancelError = ''" rows="3" class="form-control" placeholder="Contoh: pembeli batal membeli sebelum membayar"
                          :aria-invalid="cancelError !== ''" aria-describedby="cancel-reason-error"></textarea>
                <p id="cancel-reason-error" class="form-error" x-show="cancelError" x-text="cancelError" role="alert"></p>
            </div>
            <div class="mt-6 flex justify-between gap-3">
                <x-button variant="secondary" type="button" @click="cancelOpen = false" x-init="$watch('cancelOpen', v => v && $nextTick(() => $el.focus()))">Kembali</x-button>
                <button type="button" @click="cancel()" :aria-busy="busy" class="inline-flex h-12 items-center justify-center rounded-control bg-danger px-5 text-label font-bold text-white">Batalkan transaksi</button>
            </div>
        </div>
    </div>
</div>
</x-layouts.app>
