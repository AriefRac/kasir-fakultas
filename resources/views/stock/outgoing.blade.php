<x-layouts.app title="Retur, rusak & kedaluwarsa">
    <x-page-header title="Retur, rusak & kedaluwarsa" subtitle="Barang keluar dari showcase tanpa terjual." :back="route('stock.index')" />

    <form method="POST" action="{{ route('stock.outgoing.store') }}" class="flex flex-wrap gap-6" x-data="{ type: @js(old('type', 'return_to_supplier')) }">
        @csrf
        <x-card title="Catat barang keluar" class="flex-[999_1_560px]">
            <fieldset class="mb-5">
                <legend class="form-label">Jenis</legend>
                <div class="grid gap-3 sm:grid-cols-3">
                    <label class="choice-card"><input type="radio" name="type" value="return_to_supplier" x-model="type" class="size-5 accent-primary"> <span class="font-bold">Retur ke supplier</span></label>
                    <label class="choice-card"><input type="radio" name="type" value="damaged" x-model="type" class="size-5 accent-primary"> <span class="font-bold">Rusak</span></label>
                    <label class="choice-card"><input type="radio" name="type" value="expired" x-model="type" class="size-5 accent-primary"> <span class="font-bold">Kedaluwarsa</span></label>
                </div>
            </fieldset>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-select name="placement_id" label="Barang" :options="$placements->mapWithKeys(fn ($p) => [$p->id => $p->product->name.' · '.$p->showcase->name.' (stok '.$p->stock.')'])" placeholder="Pilih barang" required class="sm:col-span-2" />
                <x-input name="qty" type="number" min="1" label="Qty" required />
                <div x-show="type === 'expired'"><x-input name="expiry_date" type="date" label="Tanggal kedaluwarsa" /></div>
                <x-textarea name="note" label="Alasan" required rows="2" class="sm:col-span-2" />
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <x-button variant="secondary" :href="route('stock.index')">Batal</x-button>
                <x-button size="lg">Simpan</x-button>
            </div>
        </x-card>
        <div class="flex w-full flex-col gap-4">
            <div x-show="type !== 'return_to_supplier'">
                @if (auth()->user()->isKasir())
                    <x-alert tone="warning">Catatan rusak/kedaluwarsa dari kasir harus diverifikasi Admin. Stok baru berkurang setelah diverifikasi.</x-alert>
                @else
                    <x-alert tone="info">Input Admin langsung terverifikasi dan tercatat di audit log.</x-alert>
                @endif
            </div>
            <x-alert tone="lock">Barang rusak atau kedaluwarsa ditanggung supplier (tidak dibayar). Barang hilang atau selisih opname minus ditanggung pengelola.</x-alert>
        </div>
    </form>
</x-layouts.app>
