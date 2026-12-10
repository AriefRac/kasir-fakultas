<x-layouts.app title="Produk & penempatan">
    <x-page-header title="Produk & penempatan" subtitle="Harga jual akhir = harga jual dasar + biaya showcase. Komisi {{ \App\Support\Money::bpToPercent($commissionBp) }} dipotong dari hak supplier.">
        <x-slot:actions>
            @can('create-master-data')
                <x-button :href="route('products.create')" icon="plus">Tambah produk</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <x-input name="q" type="search" label="Cari produk" :value="request('q')" placeholder="Nama atau kode, mis. Brownies / PRD-001" class="w-full sm:w-64" />
        <x-select name="supplier" label="Supplier" :options="$suppliers" :value="request('supplier')" placeholder="Semua" class="w-56" />
        <x-select name="status" label="Status" :options="\App\Enums\RecordStatus::options()" :value="request('status')" placeholder="Semua" class="w-40" />
        <x-button variant="secondary" icon="search">Terapkan</x-button>
    </form>

    <x-table caption="Daftar produk">
        <thead>
            <tr>
                <th scope="col" class="th">Produk</th>
                <th scope="col" class="th">Supplier</th>
                <th scope="col" class="th text-right">Harga jual dasar</th>
                <th scope="col" class="th">Penempatan (harga jual · stok)</th>
                <th scope="col" class="th text-right">Total stok</th>
                <th scope="col" class="th">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                <tr>
                    <td class="td">
                        <a href="{{ route('products.show', $product) }}" class="font-bold text-primary hover:underline">{{ $product->name }}</a>
                        <div class="text-caption text-ink-3">{{ $product->code }}{{ $product->category ? ' · '.$product->category : '' }}</div>
                    </td>
                    <td class="td">{{ $product->supplier->name }}</td>
                    <td class="td td-num">{{ rupiah($product->base_selling_price) }}</td>
                    <td class="td">
                        <div class="flex flex-wrap gap-2">
                            @forelse ($product->activePlacements as $placement)
                                <span class="inline-flex items-center gap-1.5 rounded-chip border border-line-chip px-2 py-1 text-caption font-semibold">
                                    <x-icon :name="$placement->showcase->icon()" class="size-3.5 text-ink-3" />
                                    {{ $placement->showcase->name }} · {{ rupiah($placement->pricing($commissionBp)['final_selling_price']) }} · {{ $placement->stock }}
                                </span>
                            @empty
                                <span class="text-caption text-ink-3">Tidak dijual</span>
                            @endforelse
                        </div>
                    </td>
                    <td class="td td-num">{{ $product->activePlacements->sum('stock') }}</td>
                    <td class="td"><x-status :value="$product->status" /></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="tag" title="Belum ada produk">Daftarkan supplier dulu, lalu tambahkan produk dan pilih showcase tempat barang ditaruh.</x-empty></td></tr>
            @endforelse
        </tbody>
    </x-table>
    {{ $products->links() }}
</x-layouts.app>
