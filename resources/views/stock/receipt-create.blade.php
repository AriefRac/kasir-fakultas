<x-layouts.app title="Barang masuk">
    <x-page-header title="Barang masuk" subtitle="Catat qty per showcase. Sistem membuat tanda terima titip (PDF)." :back="route('stock.index')" />

    <x-card class="mb-6">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <x-select name="supplier" label="Supplier" :options="$suppliers" :value="$supplier?->id" placeholder="Pilih supplier" class="w-full sm:w-80" onchange="this.form.submit()" />
            <x-button variant="secondary">Tampilkan barang</x-button>
        </form>
        <p class="mt-3 text-caption text-ink-3">Barang yang penempatannya belum terdaftar belum bisa dijual dan tidak dicatat di sini. Minta Admin atau Dosen mendaftarkan produknya dulu.</p>
    </x-card>

    @if ($supplier)
        @if ($placements->isEmpty())
            <x-alert tone="warning">Supplier ini belum punya produk dengan penempatan aktif.</x-alert>
        @else
            <form method="POST" action="{{ route('stock.receipts.store') }}">
                @csrf
                <input type="hidden" name="supplier_id" value="{{ $supplier->id }}">
                <x-table caption="Barang masuk dari {{ $supplier->name }}">
                    <thead>
                        <tr>
                            <th scope="col" class="th">Produk</th>
                            <th scope="col" class="th">Showcase</th>
                            <th scope="col" class="th text-right">Stok sekarang</th>
                            <th scope="col" class="th w-36">Qty masuk</th>
                            <th scope="col" class="th w-48">Kedaluwarsa (opsional)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($placements->values() as $i => $placement)
                            <tr>
                                <td class="td font-bold">{{ $placement->product->name }}</td>
                                <td class="td"><span class="inline-flex items-center gap-2">{{ $placement->showcase->name }} @if ($placement->isCold())<x-cold />@endif</span></td>
                                <td class="td td-num">{{ $placement->stock }}</td>
                                <td class="td">
                                    <input type="hidden" name="lines[{{ $i }}][placement_id]" value="{{ $placement->id }}">
                                    <label class="sr-only" for="qty-{{ $i }}">Qty {{ $placement->label() }}</label>
                                    <input id="qty-{{ $i }}" type="number" min="0" name="lines[{{ $i }}][qty]" value="{{ old("lines.$i.qty") }}" class="form-control h-11" inputmode="numeric">
                                </td>
                                <td class="td">
                                    <label class="sr-only" for="exp-{{ $i }}">Kedaluwarsa {{ $placement->label() }}</label>
                                    <x-date-shell :button-id="'exp-'.$i" placeholder="Opsional"><input id="exp-{{ $i }}-native" type="date" name="lines[{{ $i }}][expiry_date]" value="{{ old("lines.$i.expiry_date") }}" x-ref="native" class="select-native" tabindex="-1" aria-hidden="true"></x-date-shell>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
                <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                    <x-input name="note" label="Catatan (opsional)" class="w-full sm:w-96" />
                    <x-button size="lg" icon="package-plus">Simpan barang masuk</x-button>
                </div>
            </form>
        @endif
    @endif
</x-layouts.app>
