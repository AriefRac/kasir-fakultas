<x-layouts.app title="Stok">
    <x-page-header title="Stok" subtitle="Stok per showcase beserta total per produk (FR-STK-08).">
        <x-slot:actions>@include('stock.partials.actions')</x-slot:actions>
    </x-page-header>
    @include('stock.nav')

    @if ($pendingCount > 0 && auth()->user()->isAdmin())
        <x-alert tone="warning" class="mb-4">
            Ada {{ $pendingCount }} catatan rusak/kedaluwarsa dari kasir yang menunggu verifikasi.
            <a href="{{ route('stock.movements', ['status' => 'pending']) }}" class="font-bold underline">Periksa</a>
        </x-alert>
    @endif

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <x-input name="q" label="Cari produk" :value="request('q')" class="w-full sm:w-64" />
        <x-select name="showcase" label="Showcase" :options="$showcases->pluck('name', 'id')" :value="request('showcase')" placeholder="Semua" class="w-48" />
        <x-button variant="secondary" icon="search">Terapkan</x-button>
    </form>

    <x-table caption="Stok per showcase">
        <thead>
            <tr>
                <th scope="col" class="th">Produk</th>
                <th scope="col" class="th">Supplier</th>
                @foreach ($showcases as $showcase)
                    <th scope="col" class="th text-right">
                        <span class="inline-flex items-center gap-1"><x-dynamic-component :component="'lucide-'.$showcase->icon()" class="size-3.5" aria-hidden="true" />{{ $showcase->name }}</span>
                    </th>
                @endforeach
                <th scope="col" class="th text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                @php $byShowcase = $product->activePlacements->keyBy('showcase_id'); @endphp
                <tr>
                    <td class="td font-bold">{{ $product->name }}</td>
                    <td class="td text-ink-2">{{ $product->supplier->name }}</td>
                    @foreach ($showcases as $showcase)
                        @php $placement = $byShowcase->get($showcase->id); @endphp
                        <td class="td td-num {{ $placement && $placement->stock <= 0 ? 'text-danger' : '' }}">{{ $placement ? $placement->stock : '–' }}</td>
                    @endforeach
                    <td class="td td-num text-[16px]">{{ $product->activePlacements->sum('stock') }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $showcases->count() + 3 }}"><x-empty icon="package" title="Belum ada stok">Daftarkan produk dan catat barang masuk.</x-empty></td></tr>
            @endforelse
        </tbody>
    </x-table>
    <p class="mt-3 text-caption text-ink-3">Tanda "–" berarti produk tidak ditaruh di showcase itu. Angka merah berarti stok habis atau minus; periksa saat opname.</p>
</x-layouts.app>
