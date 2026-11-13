<x-layouts.app :title="$product->name">
    <x-page-header :title="$product->name" :subtitle="$product->code.' · '.$product->supplier->name" :back="route('products.index')">
        <x-slot:actions>
            @can('manage-master-data')
                <x-button variant="secondary" :href="route('products.edit', $product)" icon="pencil">Ubah produk</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="flex flex-col gap-6">
            <x-card title="Penempatan & rincian harga jual" flush>
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr>
                            <th scope="col" class="th">Showcase</th>
                            <th scope="col" class="th text-right">Harga beli</th>
                            <th scope="col" class="th text-right">Markup</th>
                            <th scope="col" class="th text-right">Biaya showcase</th>
                            <th scope="col" class="th text-right">Harga jual</th>
                            <th scope="col" class="th text-right">Stok</th>
                            <th scope="col" class="th">Status</th>
                            <th scope="col" class="th"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($product->placements->sortBy(fn ($p) => $p->status->value) as $placement)
                            @php $price = $placement->pricing($markupBp); @endphp
                            <tr>
                                <td class="td">
                                    <div class="flex items-center gap-2 font-bold">
                                        <x-dynamic-component :component="'lucide-'.$placement->showcase->icon()" class="size-4 text-ink-3" aria-hidden="true" />
                                        {{ $placement->showcase->name }}
                                        @if ($placement->isCold())<x-cold />@endif
                                    </div>
                                    @if ($placement->cold_fee_override !== null)<div class="text-caption text-ink-3">Biaya showcase khusus penempatan ini</div>@endif
                                </td>
                                <td class="td td-num">{{ rupiah($price['purchase_price']) }}</td>
                                <td class="td td-num">{{ rupiah($price['markup_unit']) }}</td>
                                <td class="td td-num">{{ $price['cold_fee'] ? rupiah($price['cold_fee']) : '-' }}</td>
                                <td class="td td-num text-[16px]">{{ rupiah($price['selling_price']) }}</td>
                                <td class="td td-num">{{ $placement->stock }}</td>
                                <td class="td"><x-status :value="$placement->status" /></td>
                                <td class="td text-right">
                                    @if ($placement->status === \App\Enums\PlacementStatus::Active)
                                        @can('manage-master-data')
                                            <div class="flex justify-end gap-1">
                                                <x-button variant="text" size="sm" :href="route('placements.edit', $placement)">Ubah</x-button>
                                                @if ($placement->stock === 0)
                                                    <x-confirm :action="route('placements.end', $placement)" title="Akhiri penempatan di {{ $placement->showcase->name }}?" variant="danger" trigger="Akhiri" trigger-variant="text" confirm="Akhiri penempatan">
                                                        Produk ini tidak lagi dijual dari {{ $placement->showcase->name }}. Riwayat transaksi tetap tersimpan.
                                                    </x-confirm>
                                                @endif
                                            </div>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-card>

            @can('create-placement-for', $product)
                <x-card title="Tambah ke showcase lain">
                    @if ($availableShowcases->isEmpty())
                        <x-button disabled aria-describedby="no-showcase">Tambah ke showcase lain</x-button>
                        <p id="no-showcase" class="form-hint">Produk sudah ada di semua showcase aktif.</p>
                    @else
                        <form method="POST" action="{{ route('placements.store', $product) }}" class="flex flex-wrap items-end gap-3">
                            @csrf
                            <x-select name="showcase_id" label="Showcase" :options="$availableShowcases->mapWithKeys(fn ($s) => [$s->id => $s->name.($s->cold_fee ? ' (+'.rupiah($s->cold_fee).')' : '')])" class="w-72" />
                            <x-button variant="soft" icon="plus">Tambah penempatan</x-button>
                        </form>
                    @endif
                </x-card>
            @endcan
        </div>

        <x-card title="Data produk">
            <dl class="space-y-3 text-[15px]">
                <div class="flex justify-between gap-4"><dt class="text-ink-3">Supplier</dt><dd class="text-right font-semibold"><a href="{{ route('suppliers.show', $product->supplier) }}" class="text-primary hover:underline">{{ $product->supplier->name }}</a></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-ink-3">Harga beli</dt><dd class="font-bold">{{ rupiah($product->purchase_price) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-ink-3">Markup berlaku</dt><dd class="font-semibold">{{ \App\Support\Money::bpToPercent($markupBp) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-ink-3">Kategori</dt><dd class="font-semibold">{{ $product->category ?? '-' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-ink-3">Status</dt><dd><x-status :value="$product->status" /></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-ink-3">Total stok</dt><dd class="font-bold">{{ $product->placements->where('status', \App\Enums\PlacementStatus::Active)->sum('stock') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-ink-3">Didaftarkan</dt><dd class="text-right font-semibold">{{ $product->creator?->name ?? '-' }}<br><span class="text-caption text-ink-3">{{ wib_date($product->created_at) }}</span></dd></div>
            </dl>
        </x-card>
    </div>
</x-layouts.app>
