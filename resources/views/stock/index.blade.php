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
        <x-input name="q" type="search" label="Cari produk" :value="request('q')" placeholder="Nama produk, mis. Donat" class="w-full sm:w-64" />
        <x-select name="showcase" label="Showcase" :options="$showcases->pluck('name', 'id')" :value="request('showcase')" placeholder="Semua" class="w-48" />
        <x-button variant="secondary" icon="search">Terapkan</x-button>
    </form>

    {{-- HP: daftar kartu --}}
    <ul data-mobile-list class="space-y-3 md:hidden" aria-label="Stok per showcase">
        @forelse ($products as $product)
            @php $byShowcase = $product->activePlacements->keyBy('showcase_id'); @endphp
            <li class="rounded-card bg-surface p-4 shadow-soft">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-bold">{{ $product->name }}</p>
                        <p class="text-caption text-ink-3">{{ $product->supplier->name }}</p>
                    </div>
                    <p class="shrink-0 text-right"><span class="block text-[18px] font-bold">{{ $product->activePlacements->sum('stock') }}</span><span class="text-caption text-ink-3">total</span></p>
                </div>
                <ul class="mt-3 flex flex-wrap gap-2" aria-label="Stok per showcase {{ $product->name }}">
                    @foreach ($showcases as $showcase)
                        @php $placement = $byShowcase->get($showcase->id); @endphp
                        @if ($placement)
                            <li @class(['inline-flex items-center gap-1 rounded-full bg-page px-2.5 py-1 text-[13px]', 'text-danger' => $placement->stock <= 0])>
                                <x-icon :name="$showcase->icon()" class="size-3.5" /> {{ $showcase->name }} <span class="font-bold">{{ $placement->stock }}</span>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </li>
        @empty
            <li class="rounded-card bg-surface p-4 shadow-soft"><x-empty icon="package" title="Belum ada stok">Daftarkan produk dan catat barang masuk.</x-empty></li>
        @endforelse
    </ul>

    <x-table caption="Stok per showcase" class="max-md:hidden">
        <thead>
            <tr>
                <th scope="col" class="th">Produk</th>
                <th scope="col" class="th">Supplier</th>
                @foreach ($showcases as $showcase)
                    <th scope="col" class="th text-right">
                        <span class="inline-flex items-center gap-1"><x-icon :name="$showcase->icon()" class="size-3.5" />{{ $showcase->name }}</span>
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
