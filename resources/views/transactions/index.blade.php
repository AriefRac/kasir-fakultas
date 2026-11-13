@php
    $isKasir = auth()->user()->isKasir();
    $statusFilters = ['' => 'Semua'] + \App\Enums\TransactionStatus::options();
@endphp
<x-layouts.app :title="$isKasir ? 'Riwayat transaksi' : 'Transaksi'">
    <x-page-header :title="$isKasir ? 'Riwayat transaksi' : 'Transaksi'" :subtitle="$isKasir ? 'Transaksi yang Anda layani. Ajukan refund dari halaman detail.' : 'Semua transaksi LUNAS. Pembatalan sebelum lunas tidak disimpan di sini; lihat log pembatalan kasir.'" />

    <x-alert tone="info" class="mb-4" title="Laptop mati atau browser tertutup setelah pembeli membayar?">
        Cari no. referensi pembayaran di bawah. Jika transaksi tidak ditemukan, ulangi transaksi di Kasir dengan no. referensi yang sama.
    </x-alert>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <input type="hidden" name="status" value="{{ request('status') }}">
        <x-input name="q" label="Cari no. transaksi / no. referensi" :value="$search" class="w-full sm:w-72" inputmode="search" />
        <x-input name="date" type="date" label="Tanggal" :value="request('date')" class="w-44" />
        @unless ($isKasir)
            <x-select name="cashier" label="Kasir" :options="$cashiers" :value="request('cashier')" placeholder="Semua" class="w-48" />
        @endunless
        <x-button variant="secondary" icon="search">Cari</x-button>
    </form>

    <div class="mb-4 flex flex-wrap gap-2" role="group" aria-label="Filter status">
        @foreach ($statusFilters as $value => $label)
            @php $active = (string) request('status', '') === (string) $value; $count = $value === '' ? $counts->sum() : ($counts[$value] ?? 0); @endphp
            <a href="{{ request()->fullUrlWithQuery(['status' => $value ?: null, 'page' => null]) }}" aria-pressed="{{ $active ? 'true' : 'false' }}"
               @class(['inline-flex h-11 items-center gap-2 rounded-full px-5 text-[15px] font-bold', 'bg-primary text-white' => $active, 'border border-line-chip bg-surface text-ink' => ! $active])>
                {{ $label }} <span @class(['text-caption', 'text-white' => $active, 'text-ink-3' => ! $active])>{{ $count }}</span>
            </a>
        @endforeach
    </div>

    <x-table caption="Daftar transaksi">
        <thead>
            <tr>
                <th scope="col" class="th">No. transaksi</th>
                <th scope="col" class="th">Waktu</th>
                @unless ($isKasir)<th scope="col" class="th">Kasir</th>@endunless
                <th scope="col" class="th">Barang</th>
                <th scope="col" class="th">No. referensi</th>
                <th scope="col" class="th text-right">Total</th>
                <th scope="col" class="th">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $trx)
                <tr>
                    <td class="td"><a href="{{ route('transactions.show', $trx) }}" class="font-bold whitespace-nowrap text-primary hover:underline">{{ $trx->number }}</a></td>
                    <td class="td whitespace-nowrap">{{ wib_date($trx->paid_at) }}<div class="text-caption text-ink-3">{{ wib_time($trx->paid_at) }}</div></td>
                    @unless ($isKasir)<td class="td">{{ $trx->cashier->name }}@if ($trx->served_by_admin)<div class="text-caption text-ink-3">dilayani Admin</div>@endif</td>@endunless
                    <td class="td max-w-80 text-[14px] text-ink-2">{{ $trx->items->map(fn ($i) => $i->product_name.' · '.$i->showcase_name.' ×'.$i->qty)->implode(', ') }}</td>
                    <td class="td font-semibold tracking-wide">{{ $trx->referenceNumbers() }}</td>
                    <td class="td td-num">{{ rupiah($trx->total) }}</td>
                    <td class="td"><x-status :value="$trx->status" /></td>
                </tr>
            @empty
                <tr><td colspan="7">
                    <x-empty icon="receipt-text" :title="$search !== '' ? 'Tidak ada transaksi dengan nomor itu' : 'Belum ada transaksi'">
                        @if ($search !== '')Jika pembeli sudah membayar tetapi transaksi belum tersimpan, ulangi transaksi di Kasir dengan no. referensi {{ $search }}.@endif
                    </x-empty>
                </td></tr>
            @endforelse
        </tbody>
    </x-table>
    {{ $transactions->links() }}
</x-layouts.app>
