<x-layouts.app title="Input opname">
    <x-page-header title="Input opname" subtitle="Hitung fisik semua barang di satu showcase." :back="route('stock.opnames.index')" />

    <x-card class="mb-6">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <x-select name="showcase" label="Showcase" :options="$showcases->pluck('name', 'id')" :value="$showcase?->id" placeholder="Pilih showcase" class="w-full sm:w-72" onchange="this.form.submit()" />
            <x-button variant="secondary">Tampilkan barang</x-button>
        </form>
    </x-card>

    @if ($showcase)
        <form method="POST" action="{{ route('stock.opnames.store') }}" x-data="{ counts: {} }">
            @csrf
            <input type="hidden" name="showcase_id" value="{{ $showcase->id }}">
            <x-table caption="Hitungan fisik {{ $showcase->name }}">
                <thead>
                    <tr>
                        <th scope="col" class="th">Produk</th>
                        <th scope="col" class="th text-right">Stok sistem</th>
                        <th scope="col" class="th w-40">Hitungan fisik</th>
                        <th scope="col" class="th text-right">Selisih</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($placements as $placement)
                        <tr>
                            <td class="td font-bold">{{ $placement->product->name }}</td>
                            <td class="td td-num">{{ $placement->stock }}</td>
                            <td class="td">
                                <label class="sr-only" for="c-{{ $placement->id }}">Hitungan {{ $placement->product->name }}</label>
                                <input id="c-{{ $placement->id }}" type="number" min="0" name="counts[{{ $placement->id }}]" x-model="counts[{{ $placement->id }}]" value="{{ old('counts.'.$placement->id) }}" class="form-control h-11" required inputmode="numeric">
                            </td>
                            <td class="td td-num" :class="(counts[{{ $placement->id }}] ?? '') !== '' && counts[{{ $placement->id }}] - {{ $placement->stock }} < 0 ? 'text-danger' : ''"
                                x-text="(counts[{{ $placement->id }}] ?? '') === '' ? '–' : (counts[{{ $placement->id }}] - {{ $placement->stock }} > 0 ? '+' : '') + (counts[{{ $placement->id }}] - {{ $placement->stock }})">–</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                <x-input name="note" label="Catatan (opsional)" class="w-full sm:w-96" />
                <x-button size="lg" icon="send">Ajukan opname</x-button>
            </div>
            <p class="mt-2 text-caption text-ink-3">{{ auth()->user()->isAdmin() ? 'Opname yang Anda input disetujui Dosen Pengawas.' : 'Opname kasir disetujui Admin.' }} Stok baru disesuaikan setelah disetujui.</p>
        </form>
    @endif
</x-layouts.app>
