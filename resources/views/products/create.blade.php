@php
    $showcaseData = $showcases->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'cold_fee' => $s->cold_fee, 'is_cold' => $s->isCold(), 'icon' => $s->icon(), 'default' => $s->type === \App\Enums\ShowcaseType::GeneralShelf])->values();
    $defaultChecked = old('showcases', $showcaseData->where('default', true)->pluck('id')->take(1)->all());
@endphp
<x-layouts.app title="Tambah produk">
    <x-page-header title="Tambah produk" subtitle="Satu produk bisa ditaruh di beberapa showcase dengan harga jual berbeda." :back="route('products.index')" />

    @if ($suppliers->isEmpty())
        <x-alert tone="warning" title="Belum ada supplier aktif">Tambahkan supplier dulu sebelum mendaftarkan produk. <a href="{{ route('suppliers.create') }}" class="font-bold underline">Tambah supplier</a></x-alert>
    @else
    <form method="POST" action="{{ route('products.store') }}" class="flex flex-wrap gap-6"
          x-data="{
              price: @js((string) old('base_selling_price', '')),
              bp: {{ $commissionBp }},
              showcases: @js($showcaseData),
              checked: @js(array_map('intval', (array) $defaultChecked)),
              commission() { const p = Number(this.price || 0); return Math.floor((p * this.bp + 5000) / 10000); },
              selling(s) { const p = Number(this.price || 0); return p ? p + s.cold_fee : 0; },
              rp(v) { return 'Rp' + Number(v || 0).toLocaleString('id-ID'); },
          }">
        @csrf
        <div class="flex flex-[999_1_560px] flex-col gap-6">
            <x-card title="Data produk">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-select name="supplier_id" label="Supplier" :options="$suppliers->pluck('name', 'id')" :value="$selectedSupplier" placeholder="Pilih supplier" required class="sm:col-span-2" />
                    <x-input name="name" label="Nama produk" required class="sm:col-span-2" placeholder="Contoh: Es Teh Botol" />
                    <x-input name="category" label="Kategori (opsional)" placeholder="Makanan, minuman, ..." />
                    <div>
                        <x-label for="f-base_selling_price">Harga jual dasar per unit</x-label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center font-bold text-ink-2">Rp</span>
                            <input id="f-base_selling_price" type="text" inputmode="numeric" class="form-control pl-11 font-bold" required
                                   :value="price ? Number(price).toLocaleString('id-ID') : ''"
                                   @input="price = $event.target.value.replace(/[^0-9]/g, ''); $event.target.value = price ? Number(price).toLocaleString('id-ID') : ''"
                                   @error('base_selling_price') aria-invalid="true" @enderror aria-describedby="price-hint">
                            <input type="hidden" name="base_selling_price" :value="price">
                        </div>
                        <p id="price-hint" class="form-hint">Harga yang disepakati dengan supplier.</p>
                        <x-input-error name="base_selling_price" />
                    </div>
                </div>
            </x-card>

            <x-card title="Taruh di showcase" subtitle="Sistem membuat satu penempatan untuk setiap showcase yang dicentang. Biaya showcase ikut showcase yang dipilih.">
                <fieldset>
                    <legend class="sr-only">Pilih showcase</legend>
                    <div class="grid gap-3">
                        <template x-for="s in showcases" :key="s.id">
                            <label class="choice-card justify-between">
                                <span class="flex items-center gap-3">
                                    <input type="checkbox" name="showcases[]" :value="s.id" x-model.number="checked" class="size-5 accent-primary">
                                    <span>
                                        <span class="flex items-center gap-2 font-bold"><span x-text="s.name"></span>
                                            <span x-show="s.is_cold" class="inline-flex h-6 items-center gap-1 rounded-chip bg-cold-soft px-2 text-caption font-bold text-cold"><x-icon name="snowflake" class="size-3.5" /> Dingin</span>
                                        </span>
                                        <span class="text-caption text-ink-3" x-text="s.cold_fee ? 'Biaya showcase ' + rp(s.cold_fee) + '/pcs' : 'Tanpa biaya tambahan'"></span>
                                    </span>
                                </span>
                                <span class="text-right"><span class="block text-caption text-ink-3">Harga jual</span><span class="text-[17px] font-bold" x-text="price ? rp(selling(s)) : '-'"></span></span>
                            </label>
                        </template>
                    </div>
                    <x-input-error name="showcases" />
                </fieldset>
                <p class="mt-3 text-caption text-ink-3" x-text="checked.length ? checked.length + ' penempatan akan dibuat.' : 'Pilih minimal satu showcase.'"></p>
            </x-card>

            <div class="flex justify-end gap-3">
                <x-button variant="secondary" :href="route('products.index')">Batal</x-button>
                <x-button size="lg">Simpan produk</x-button>
            </div>
        </div>

        <div class="flex w-full flex-col gap-4">
            <x-card title="Rincian harga jual">
                <dl class="space-y-2 text-[15px]">
                    <div class="flex justify-between"><dt class="text-ink-2">Harga jual dasar (Rak Umum)</dt><dd class="font-bold" x-text="rp(price)"></dd></div>
                    <div class="flex justify-between"><dt class="text-ink-2">Komisi {{ \App\Support\Money::bpToPercent($commissionBp) }}</dt><dd class="font-bold" x-text="rp(commission())"></dd></div>
                    <div class="flex justify-between"><dt class="text-ink-2">Hak supplier</dt><dd class="font-bold" x-text="rp(Number(price || 0) - commission())"></dd></div>
                    <div class="flex justify-between"><dt class="text-ink-2">Biaya showcase</dt><dd class="font-bold">ikut showcase</dd></div>
                </dl>
                <p class="mt-3 text-caption text-ink-3">Harga jual akhir = harga jual dasar + biaya showcase. Komisi dipotong dari hak supplier, pecahan dibulatkan ke Rp1.</p>
            </x-card>
            @if (auth()->user()->isDosen())
                <x-alert tone="info">Penempatan untuk barang milik Anda sendiri harus didaftarkan Admin.</x-alert>
            @endif
        </div>
    </form>
    @endif
</x-layouts.app>
