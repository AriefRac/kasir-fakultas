<x-layouts.app :title="'Tanda terima '.$receipt->code">
    <x-page-header :title="'Tanda terima '.$receipt->code" :subtitle="$receipt->supplier->name.' · '.wib_datetime($receipt->received_at).' WIB · diterima '.$receipt->receiver->name" :back="route('stock.index')">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('stock.receipts.pdf', $receipt)" icon="download">PDF untuk supplier</x-button>
            @can('view-cost')
                <x-button variant="secondary" :href="route('stock.receipts.pdf', [$receipt, 'versi' => 'admin'])" icon="download">PDF versi Admin</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-table caption="Isi tanda terima">
        <thead>
            <tr>
                <th scope="col" class="th">Produk</th>
                <th scope="col" class="th">Showcase</th>
                <th scope="col" class="th text-right">Qty</th>
                <th scope="col" class="th">Kedaluwarsa</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($receipt->movements as $movement)
                <tr>
                    <td class="td font-bold">{{ $movement->placement->product->name }}</td>
                    <td class="td">{{ $movement->placement->showcase->name }}</td>
                    <td class="td td-num">{{ $movement->qty }}</td>
                    <td class="td">{{ $movement->expiry_date ? wib_date($movement->expiry_date) : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
    <x-alert tone="info" class="mt-4">Belum ada printer: kirim PDF ini ke supplier (misalnya lewat WhatsApp) dan simpan sebagai bukti titip. Versi supplier tidak memuat nilai titipan.</x-alert>
</x-layouts.app>
