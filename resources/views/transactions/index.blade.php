@php
    $isKasir = auth()->user()->isKasir();
    $statusFilters = ['' => 'Semua'] + \App\Enums\TransactionStatus::options();
@endphp
<x-layouts.app :title="$isKasir ? 'Riwayat transaksi' : 'Transaksi'">
    <x-page-header :title="$isKasir ? 'Riwayat transaksi' : 'Transaksi'" :subtitle="$isKasir ? 'Transaksi yang Anda layani. Transaksi LUNAS bersifat final.' : 'Semua transaksi LUNAS. Pembatalan sebelum lunas tidak disimpan di sini; lihat log pembatalan kasir.'" />

    <x-alert tone="info" class="mb-4" title="Laptop mati atau browser tertutup setelah pembeli membayar?">
        Cek riwayat menurut tanggal, jam, dan nominal. Jika transaksi tidak ditemukan, ulangi transaksi di Kasir; kecocokan dana dicek saat rekonsiliasi.
    </x-alert>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <input type="hidden" name="status" value="{{ request('status') }}">
        <x-input name="q" type="search" label="Cari no. transaksi" :value="$search" placeholder="Nomor lengkap atau sebagian, mis. 0004" class="w-full sm:w-72" inputmode="search" />
        <x-input name="date" type="date" label="Tanggal" :value="request('date')" class="w-44" />
        @unless ($isKasir)
            <x-select name="cashier" label="Kasir" :options="$cashiers" :value="request('cashier')" placeholder="Semua" class="w-48" />
        @endunless
        <x-button variant="secondary" icon="search">Cari</x-button>
    </form>

    <div class="pill-group mb-4" role="group" aria-label="Filter status">
        @foreach ($statusFilters as $value => $label)
            @php $active = (string) request('status', '') === (string) $value; $count = $value === '' ? $counts->sum() : ($counts[$value] ?? 0); @endphp
            <x-filter-pill :href="request()->fullUrlWithQuery(['status' => $value ?: null, 'page' => null])" :active="$active" :count="$count">{{ $label }}</x-filter-pill>
        @endforeach
    </div>

    {{-- HP: daftar kartu --}}
    <ul data-mobile-list class="space-y-3 md:hidden" aria-label="Daftar transaksi">
        @forelse ($transactions as $trx)
            <li class="relative rounded-card bg-surface p-4 shadow-soft has-[a:focus-visible]:outline-2 has-[a:focus-visible]:outline-primary">
                <div class="flex items-start justify-between gap-3">
                    <a href="{{ route('transactions.show', $trx) }}" class="font-bold text-primary after:absolute after:inset-0 focus:outline-none">{{ $trx->number }}</a>
                    <span class="shrink-0 text-[16px] font-bold">{{ rupiah($trx->total) }}</span>
                </div>
                <p class="mt-1 text-caption text-ink-3">{{ wib_date($trx->paid_at) }} · {{ wib_time($trx->paid_at) }}@unless ($isKasir) · {{ $trx->cashier->name }}@endunless · {{ $trx->items->sum('qty') }} barang</p>
                <div class="mt-2"><x-status :value="$trx->status" /></div>
            </li>
        @empty
            <li class="rounded-card bg-surface p-4 shadow-soft">
                <x-empty icon="receipt-text" :title="$search !== '' ? 'Tidak ada transaksi dengan nomor itu' : 'Belum ada transaksi'" />
            </li>
        @endforelse
    </ul>

    <x-table caption="Daftar transaksi" class="max-md:hidden">
        <thead>
            <tr>
                <th scope="col" class="th">No. transaksi</th>
                <th scope="col" class="th">Waktu</th>
                @unless ($isKasir)<th scope="col" class="th">Kasir</th>@endunless
                <th scope="col" class="th">Barang</th>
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
                    <td class="td td-num">{{ rupiah($trx->total) }}</td>
                    <td class="td"><x-status :value="$trx->status" /></td>
                </tr>
            @empty
                <tr><td colspan="{{ $isKasir ? 5 : 6 }}">
                    <x-empty icon="receipt-text" :title="$search !== '' ? 'Tidak ada transaksi dengan nomor itu' : 'Belum ada transaksi'">
                        @if ($search !== '')Jika pembeli sudah membayar tetapi transaksi belum tersimpan, ulangi transaksi di Kasir.@endif
                    </x-empty>
                </td></tr>
            @endforelse
        </tbody>
    </x-table>
    {{ $transactions->links() }}
</x-layouts.app>
