<x-layouts.app title="Log pembatalan kasir">
    <x-page-header title="Log pembatalan kasir" subtitle="Transaksi yang dibatalkan setelah kasir menekan Bayar. Cocokkan dengan dana belum teridentifikasi (FR-REK-08)." :back="route('audit.index')" />

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <x-input name="amount" label="Nominal" money :value="$amount" class="w-48" />
        <x-input name="from" type="date" label="Dari" :value="request('from')" class="w-44" />
        <x-input name="to" type="date" label="Sampai" :value="request('to')" class="w-44" />
        <x-button variant="secondary" icon="search">Terapkan</x-button>
    </form>

    <x-table caption="Log pembatalan kasir">
        <thead>
            <tr>
                <th scope="col" class="th">#</th>
                <th scope="col" class="th">Waktu</th>
                <th scope="col" class="th">Kasir</th>
                <th scope="col" class="th text-right">Total</th>
                <th scope="col" class="th">Isi keranjang</th>
                <th scope="col" class="th">No. ref</th>
                <th scope="col" class="th">Alasan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $log)
                <tr class="align-top">
                    <td class="td text-caption text-ink-3">{{ $log->id }}</td>
                    <td class="td whitespace-nowrap">{{ wib_datetime($log->created_at) }}</td>
                    <td class="td">{{ $log->user?->name ?? ($log->after['cashier_name'] ?? '-') }}</td>
                    <td class="td td-num">{{ rupiah($log->after['total'] ?? 0) }}</td>
                    <td class="td text-[14px] text-ink-2">{{ collect($log->after['items'] ?? [])->map(fn ($i) => ($i['product_name'] ?? '').' · '.($i['showcase_name'] ?? '').' ×'.($i['qty'] ?? 0))->implode(', ') }}</td>
                    <td class="td">{{ $log->after['reference_number'] ?? '-' }}</td>
                    <td class="td text-[14px]">{{ $log->after['reason'] ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="circle-x" title="Tidak ada pembatalan setelah Bayar" /></td></tr>
            @endforelse
        </tbody>
    </x-table>
</x-layouts.app>
