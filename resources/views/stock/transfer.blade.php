@php
    $options = $placements->map(fn ($p) => ['id' => $p->id, 'product_id' => $p->product_id, 'label' => $p->product->name.' · '.$p->showcase->name.' (stok '.$p->stock.')', 'showcase' => $p->showcase->name])->values();
@endphp
<x-layouts.app title="Pindah stok">
    <x-page-header title="Pindah stok" subtitle="Antar-showcase untuk produk yang sama, misalnya mendinginkan barang dari Rak Umum ke Kulkas." :back="route('stock.index')" />

    @if ($placements->isEmpty())
        <x-alert tone="info">Belum ada produk yang ditaruh di lebih dari satu showcase.</x-alert>
    @else
    <form method="POST" action="{{ route('stock.transfers.store') }}" class="flex flex-wrap gap-6"
          x-data="{ options: @js($options), from: @js((string) old('from_placement_id', '')), to: @js((string) old('to_placement_id', '')),
                    get product() { const f = this.options.find(o => String(o.id) === this.from); return f ? f.product_id : null; },
                    get targets() { return this.options.filter(o => o.product_id === this.product && String(o.id) !== this.from); } }">
        @csrf
        <x-card title="Pindah" class="flex-[999_1_560px]">
            <div class="grid gap-5">
                <div>
                    <x-label for="from">Dari</x-label>
                    <x-select-shell button-id="from">
                    <select id="from-native" name="from_placement_id" x-ref="native" x-model="from" @change="to = ''" class="select-native" tabindex="-1" aria-hidden="true" required>
                        <option value="">Pilih barang dan showcase asal</option>
                        <template x-for="o in options" :key="o.id"><option :value="o.id" x-text="o.label" :selected="String(o.id) === from"></option></template>
                    </select>
                    </x-select-shell>
                    <x-input-error name="from_placement_id" />
                </div>
                <div>
                    <x-label for="to">Ke</x-label>
                    <x-select-shell button-id="to">
                    <select id="to-native" name="to_placement_id" x-ref="native" x-model="to" class="select-native" tabindex="-1" aria-hidden="true" required :disabled="!from">
                        <option value="">Pilih showcase tujuan</option>
                        <template x-for="o in targets" :key="o.id"><option :value="o.id" x-text="o.label" :selected="String(o.id) === to"></option></template>
                    </select>
                    </x-select-shell>
                    <x-input-error name="to_placement_id" />
                </div>
                <x-input name="qty" type="number" min="1" label="Qty" required class="max-w-40" />
                <x-input name="note" label="Catatan (opsional)" />
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <x-button variant="secondary" :href="route('stock.index')">Batal</x-button>
                <x-button size="lg" icon="arrow-left-right">Pindahkan</x-button>
            </div>
        </x-card>
        <div class="flex w-full flex-col gap-4">
            <x-alert tone="info">Total stok produk tidak berubah. Harga jual mengikuti showcase tujuan, misalnya Kulkas menambah biaya showcase.</x-alert>
        </div>
    </form>
    @endif
</x-layouts.app>
