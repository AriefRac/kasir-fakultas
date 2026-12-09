<x-layouts.app :title="$supplier->name">
    <x-page-header :title="$supplier->name" :subtitle="$supplier->code.' · '.$supplier->type->label()" :back="route('suppliers.index')">
        <x-slot:actions>
            @can('manage-master-data')
                <x-button variant="secondary" :href="route('suppliers.edit', $supplier)" icon="pencil">Ubah</x-button>
            @endcan
            @can('create-placement-for', $supplier)
                <x-button :href="route('products.create', ['supplier' => $supplier->id])" icon="plus">Tambah produk</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <x-card title="Produk" flush>
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr>
                        <th scope="col" class="th">Produk</th>
                        <th scope="col" class="th text-right">Harga jual dasar</th>
                        <th scope="col" class="th">Showcase · harga jual · stok</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($supplier->products as $product)
                        <tr>
                            <td class="td"><a href="{{ route('products.show', $product) }}" class="font-bold text-primary hover:underline">{{ $product->name }}</a><div class="text-caption text-ink-3">{{ $product->code }}</div></td>
                            <td class="td td-num">{{ rupiah($product->base_selling_price) }}</td>
                            <td class="td">
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($product->activePlacements as $placement)
                                        <span class="inline-flex items-center gap-1.5 rounded-chip border border-line-chip px-2 py-1 text-caption font-semibold">
                                            {{ $placement->showcase->name }} · {{ rupiah($placement->sellingPrice()) }} · stok {{ $placement->stock }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><x-empty icon="tag" title="Belum ada produk" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>

        <div class="flex flex-col gap-6">
            <x-card title="Kontak & identitas">
                <dl class="space-y-3 text-[15px]">
                    <div class="flex justify-between gap-4"><dt class="text-ink-3">No. identitas</dt><dd class="font-semibold">{{ $supplier->identity_number ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-3">HP</dt><dd class="font-semibold">{{ $supplier->phone ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-3">Email</dt><dd class="font-semibold">{{ $supplier->email ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-3">Status</dt><dd><x-status :value="$supplier->status" /></dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-3">Didaftarkan oleh</dt><dd class="font-semibold">{{ $supplier->creator?->name ?? '-' }}</dd></div>
                </dl>
            </x-card>
            <x-card title="Rekening">
                @forelse ($supplier->bankAccounts as $account)
                    <div @class(['py-3', 'border-t border-line' => ! $loop->first])>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold">{{ $account->bank_name }} {{ $account->account_number }}</span>
                            @if ($account->valid_to === null)<x-chip tone="success">Berlaku</x-chip>@else<x-chip tone="neutral" icon="">Lama</x-chip>@endif
                        </div>
                        <div class="text-caption text-ink-3">a.n. {{ $account->account_holder }} · sejak {{ wib_date($account->valid_from) }}{{ $account->valid_to ? ' s.d. '.wib_date($account->valid_to) : '' }}</div>
                    </div>
                @empty
                    <p class="text-ink-3">Belum ada rekening. Pencairan tidak bisa ditransfer sebelum rekening diisi.</p>
                @endforelse
            </x-card>
        </div>
    </div>
</x-layouts.app>
