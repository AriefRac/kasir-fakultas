<x-layouts.app title="Supplier">
    <x-page-header title="Supplier" subtitle="Penitip barang. Rekening dipakai untuk pencairan Jumat.">
        <x-slot:actions>
            @can('create-master-data')
                <x-button :href="route('suppliers.create')" icon="plus">Tambah supplier</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <x-input name="q" type="search" label="Cari supplier" :value="request('q')" placeholder="Nama atau kode, mis. SUP-001" class="w-full sm:w-64" />
        <x-select name="status" label="Status" :options="\App\Enums\RecordStatus::options()" :value="request('status')" placeholder="Semua" class="w-40" />
        <x-button variant="secondary" icon="search">Terapkan</x-button>
    </form>

    <x-table caption="Daftar supplier">
        <thead>
            <tr>
                <th scope="col" class="th">Kode</th>
                <th scope="col" class="th">Nama</th>
                <th scope="col" class="th">Jenis</th>
                <th scope="col" class="th">No. identitas</th>
                <th scope="col" class="th">Rekening</th>
                <th scope="col" class="th text-right">Produk</th>
                <th scope="col" class="th">Status</th>
                <th scope="col" class="th"><span class="sr-only">Aksi</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($suppliers as $supplier)
                <tr>
                    <td class="td font-semibold">{{ $supplier->code }}</td>
                    <td class="td"><a href="{{ route('suppliers.show', $supplier) }}" class="font-bold text-primary hover:underline">{{ $supplier->name }}</a></td>
                    <td class="td">{{ $supplier->type->label() }}</td>
                    <td class="td">{{ mask_account($supplier->identity_number) }}</td>
                    <td class="td">{{ $supplier->bankAccount?->masked() ?? '-' }}</td>
                    <td class="td td-num">{{ $supplier->products_count }}</td>
                    <td class="td"><x-status :value="$supplier->status" /></td>
                    <td class="td text-right">
                        @can('manage-master-data')
                            <x-button variant="text" size="sm" :href="route('suppliers.edit', $supplier)">Ubah</x-button>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty icon="store" title="Belum ada supplier">Tambahkan supplier sebelum mendaftarkan produk.</x-empty></td></tr>
            @endforelse
        </tbody>
    </x-table>
    {{ $suppliers->links() }}
</x-layouts.app>
