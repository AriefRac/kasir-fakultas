<x-layouts.app title="Kelebihan bayar">
    <x-page-header title="Kelebihan bayar" subtitle="Pembeli membayar lebih dari total. Dicatat sebagai utang ke pembeli dan tidak ikut pencairan." />

    <x-table caption="Daftar kelebihan bayar">
        <thead>
            <tr>
                <th scope="col" class="th">Transaksi</th>
                <th scope="col" class="th">Kasir</th>
                <th scope="col" class="th text-right">Nominal masuk</th>
                <th scope="col" class="th text-right">Kelebihan</th>
                <th scope="col" class="th">Kontak pembeli</th>
                <th scope="col" class="th">Status</th>
                <th scope="col" class="th"><span class="sr-only">Aksi</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($overpayments as $op)
                <tr>
                    <td class="td"><a href="{{ route('transactions.show', $op->transaction) }}" class="font-bold text-primary hover:underline">{{ $op->transaction->number }}</a><div class="text-caption text-ink-3">{{ wib_datetime($op->transaction->paid_at) }}</div></td>
                    <td class="td">{{ $op->transaction->cashier->name }}</td>
                    <td class="td td-num">{{ rupiah($op->received_amount) }}<div class="text-caption font-normal text-ink-3">total {{ rupiah($op->transaction->total) }}</div></td>
                    <td class="td td-num">{{ rupiah($op->excess_amount) }}</td>
                    <td class="td">{{ $op->buyer_contact ?? '-' }}</td>
                    <td class="td"><x-status :value="$op->status" />@if ($op->returned_at)<div class="text-caption text-ink-3">{{ wib_datetime($op->returned_at) }}</div>@endif</td>
                    <td class="td text-right">
                        @if ($op->status === \App\Enums\OverpaymentStatus::Open)
                            @can('reconcile')
                                <x-confirm :action="route('overpayments.return', $op)" title="Catat pengembalian {{ rupiah($op->excess_amount) }}?" trigger="Tandai dikembalikan" confirm="Simpan">
                                    <label class="form-label mt-2" for="bc-{{ $op->id }}">Kontak / rekening pembeli</label>
                                    <input id="bc-{{ $op->id }}" name="buyer_contact" class="form-control" value="{{ $op->buyer_contact }}">
                                    <label class="form-label mt-3" for="pf-{{ $op->id }}">Bukti transfer</label>
                                    <input id="pf-{{ $op->id }}" name="proof" type="file" accept=".jpg,.jpeg,.png,.pdf" class="form-control pt-2.5" required>
                                </x-confirm>
                            @endcan
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="wallet" title="Tidak ada kelebihan bayar" /></td></tr>
            @endforelse
        </tbody>
    </x-table>
    {{ $overpayments->links() }}
</x-layouts.app>
