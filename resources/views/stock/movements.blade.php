<x-layouts.app title="Riwayat mutasi stok">
    <x-page-header title="Stok" subtitle="Setiap perubahan stok tercatat sebagai mutasi.">
        <x-slot:actions>@include('stock.partials.actions')</x-slot:actions>
    </x-page-header>
    @include('stock.nav')

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <x-select name="type" label="Jenis" :options="\App\Enums\StockMovementType::options()" :value="request('type')" placeholder="Semua" class="w-48" />
        <x-select name="status" label="Status" :options="\App\Enums\MovementStatus::options()" :value="request('status')" placeholder="Semua" class="w-44" />
        <x-select name="showcase" label="Showcase" :options="$showcases" :value="request('showcase')" placeholder="Semua" class="w-40" />
        <x-input name="date" type="date" label="Tanggal" :value="request('date')" class="w-44" />
        <x-button variant="secondary" icon="search">Terapkan</x-button>
    </form>

    <x-table caption="Riwayat mutasi stok">
        <thead>
            <tr>
                <th scope="col" class="th">Waktu</th>
                <th scope="col" class="th">Barang</th>
                <th scope="col" class="th">Jenis</th>
                <th scope="col" class="th text-right">Qty</th>
                <th scope="col" class="th">Oleh</th>
                <th scope="col" class="th">Catatan</th>
                <th scope="col" class="th">Status</th>
                <th scope="col" class="th"><span class="sr-only">Aksi</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($movements as $movement)
                <tr>
                    <td class="td whitespace-nowrap text-caption">{{ wib_datetime($movement->occurred_at) }}</td>
                    <td class="td"><span class="font-bold">{{ $movement->placement->product->name }}</span> <span class="text-ink-3">· {{ $movement->placement->showcase->name }}</span></td>
                    <td class="td">{{ $movement->type->label() }}</td>
                    <td class="td td-num {{ $movement->qty < 0 ? 'text-danger' : 'text-success' }}">{{ $movement->qty > 0 ? '+' : '' }}{{ $movement->qty }}</td>
                    <td class="td">{{ $movement->user->name }}</td>
                    <td class="td max-w-64 text-caption text-ink-2">{{ $movement->note }}@if ($movement->expiry_date)<br>Kedaluwarsa {{ wib_date($movement->expiry_date) }}@endif</td>
                    <td class="td"><x-status :value="$movement->status" /></td>
                    <td class="td">
                        @if ($movement->status === \App\Enums\MovementStatus::Pending && auth()->user()->isAdmin())
                            <div class="flex gap-1">
                                <x-confirm :action="route('stock.movements.verify', $movement)" title="Verifikasi {{ $movement->type->label() }}?" trigger="Verifikasi" :fields="['decision' => 'approve']" confirm="Verifikasi">
                                    Stok {{ $movement->placement->label() }} berkurang {{ abs($movement->qty) }}. Kerugian ditanggung supplier.
                                </x-confirm>
                                <x-confirm :action="route('stock.movements.verify', $movement)" title="Tolak catatan ini?" variant="danger" trigger="Tolak" trigger-variant="text" :fields="['decision' => 'reject']" reason="note" reason-label="Alasan penolakan" confirm="Tolak">
                                    Stok tidak berubah.
                                </x-confirm>
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty icon="history" title="Belum ada mutasi" /></td></tr>
            @endforelse
        </tbody>
    </x-table>
    {{ $movements->links() }}
</x-layouts.app>
