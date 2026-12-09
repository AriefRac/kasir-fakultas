<x-layouts.app title="Ubah produk">
    <x-page-header title="Ubah produk" :subtitle="$product->code.' · '.$product->supplier->name" :back="route('products.show', $product)" />

    <form method="POST" action="{{ route('products.update', $product) }}" class="flex flex-wrap gap-6">
        @csrf
        @method('PUT')
        <x-card title="Data produk" class="flex-[999_1_560px]">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="name" label="Nama produk" :value="$product->name" required class="sm:col-span-2" />
                <x-input name="category" label="Kategori" :value="$product->category" />
                <x-input name="base_selling_price" label="Harga jual dasar per unit" :value="$product->base_selling_price" money required hint="Berlaku untuk penjualan setelah disimpan; transaksi lama tidak berubah." />
                <x-select name="status" label="Status" :options="\App\Enums\RecordStatus::options()" :value="$product->status" />
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <x-button variant="secondary" :href="route('products.show', $product)">Batal</x-button>
                <x-button size="lg">Simpan perubahan</x-button>
            </div>
        </x-card>
        <div class="flex w-full flex-col gap-4">
            <x-alert tone="lock" title="Tercatat di audit log">Perubahan harga jual dasar dicatat dengan nilai sebelum dan sesudah, dan tidak berlaku mundur.</x-alert>
            <x-card title="Harga jual saat ini">
                @foreach ($product->activePlacements as $placement)
                    <div class="flex justify-between py-1 text-[15px]"><span class="text-ink-2">{{ $placement->showcase->name }}</span><span class="font-bold">{{ rupiah($placement->pricing($commissionBp)['final_selling_price']) }}</span></div>
                @endforeach
            </x-card>
        </div>
    </form>
</x-layouts.app>
