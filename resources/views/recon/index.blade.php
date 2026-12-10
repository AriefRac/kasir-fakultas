<x-layouts.app title="Rekonsiliasi QRIS">
    <x-page-header title="Rekonsiliasi QRIS" subtitle="Cocokkan transaksi LUNAS dengan mutasi merchant setiap hari. Hari tanpa transaksi tetap ditutup (total Rp0)." />

    <div class="mb-6 grid gap-4 [grid-template-columns:repeat(auto-fit,minmax(min(220px,100%),1fr))]">
        <x-kpi icon="clock" label="Transaksi ditahan dari pencairan" :value="$held" note="Belum cocok atau tanpa mutasi" tone="warning" />
        <x-kpi icon="wallet" label="Dana belum teridentifikasi" :value="rupiah($unidentified->sum('amount'))" :note="$unidentified->count().' mutasi · bukan pendapatan'" tone="teal" />
        <x-kpi icon="calendar-days" label="Tanggal belum ditutup" :value="collect($rows)->where('status', \App\Enums\ReconDayStatus::Open)->count()" :note="'Dalam '.count($rows).' hari terakhir'" />
    </div>

    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <x-input name="from" type="date" label="Dari" :value="$from->toDateString()" class="w-44" />
            <x-input name="to" type="date" label="Sampai" :value="$to->toDateString()" class="w-44" />
            <x-button variant="secondary" icon="search">Tampilkan</x-button>
        </form>
        @can('reconcile')
            <x-confirm :action="route('recon.close-empty')" title="Tutup tanggal tanpa transaksi?" trigger="Tutup hari tanpa transaksi" :fields="['from' => $from->toDateString(), 'to' => min($to, today())->toDateString()]" confirm="Tutup">
                Semua tanggal tanpa pembayaran antara {{ wib_date($from) }} dan {{ wib_date(min($to, today())) }} ditutup dengan total merchant Rp0.
            </x-confirm>
        @endcan
    </div>

    @can('reconcile')
        <x-card title="Impor CSV GoPay Merchant" subtitle="Unggah ekspor riwayat transaksi (satu hari atau rentang). Isi nama kolom sesuai baris judul file; pemetaan terakhir diingat." class="mb-6">
            <form method="POST" action="{{ route('recon.import') }}" enctype="multipart/form-data" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @csrf
                <x-input name="file" type="file" label="File CSV (maks. 2 MB)" accept=".csv,text/csv,text/plain" required class="sm:col-span-2 lg:col-span-4" />
                <x-input name="mapping[occurred_at]" label="Kolom waktu" :value="$csvMapping['occurred_at']" required />
                <x-input name="mapping[datetime_format]" label="Format waktu (WIB)" :value="$csvMapping['datetime_format']" hint="Format PHP, mis. d/m/Y H:i:s" required />
                <x-input name="mapping[amount]" label="Kolom nominal bruto" :value="$csvMapping['amount']" required />
                <x-input name="mapping[mdr_fee]" label="Kolom biaya MDR (opsional)" :value="$csvMapping['mdr_fee']" />
                <x-input name="mapping[status]" label="Kolom status" :value="$csvMapping['status']" required />
                <x-input name="mapping[success_value]" label="Nilai status sukses" :value="$csvMapping['success_value']" required />
                <x-input name="mapping[merchant_ref]" label="Kolom ID transaksi (opsional)" :value="$csvMapping['merchant_ref']" />
                <div class="flex items-end"><x-button variant="primary" icon="upload">Impor</x-button></div>
            </form>
            @if ($imports->isNotEmpty())
                <ul class="mt-4 border-t border-line pt-3 text-[14px]">
                    @foreach ($imports as $import)
                        <li class="py-1"><a href="{{ route('recon.imports.show', $import) }}" class="font-bold text-primary hover:underline">{{ $import->original_name }}</a> <span class="text-ink-3">· {{ wib_date($import->created_at) }} · {{ $import->rows_new }} baru, {{ $import->rows_duplicate }} duplikat, {{ $import->rows_skipped }} dilewati</span></li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    @endcan

    <x-table caption="Rekonsiliasi per tanggal">
        <thead>
            <tr>
                <th scope="col" class="th">Tanggal</th>
                <th scope="col" class="th text-right">Pembayaran</th>
                <th scope="col" class="th text-right">Total sistem</th>
                <th scope="col" class="th text-right">Total merchant</th>
                <th scope="col" class="th text-right">Selisih</th>
                <th scope="col" class="th">Dicek</th>
                <th scope="col" class="th">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td class="td"><a href="{{ route('recon.show', $row['date']->toDateString()) }}" class="font-bold text-primary hover:underline">{{ \App\Support\Wib::dayName($row['date']) }}, {{ wib_date($row['date']) }}</a></td>
                    <td class="td td-num">{{ $row['count'] }}</td>
                    <td class="td td-num">{{ rupiah($row['system']) }}</td>
                    <td class="td td-num">{{ $row['merchant'] === null ? '-' : rupiah($row['merchant']) }}</td>
                    <td class="td td-num">
                        @if ($row['difference'] === null)<span class="font-normal text-ink-3">-</span>
                        @elseif ($row['difference'] === 0)<span class="text-success">Rp0</span>
                        @else<x-chip tone="danger">{{ rupiah($row['difference']) }}</x-chip>@endif
                    </td>
                    <td class="td">
                        @if ($row['count'] === 0)<span class="text-caption text-ink-3">Tidak ada transaksi</span>
                        @elseif ($row['unreconciled'] > 0)<x-chip tone="warning">{{ $row['unreconciled'] }} belum dicek</x-chip>
                        @elseif ($row['no_mutation'] > 0)<x-chip tone="danger">{{ $row['no_mutation'] }} tanpa mutasi</x-chip>
                        @else<x-chip tone="success">Semua cocok</x-chip>@endif
                    </td>
                    <td class="td"><x-status :value="$row['status']" /></td>
                </tr>
            @endforeach
        </tbody>
    </x-table>

    <h2 class="mt-8 mb-3 text-[20px] font-bold">Dana belum teridentifikasi</h2>
    <x-table caption="Dana belum teridentifikasi">
        <thead><tr><th scope="col" class="th">Tanggal</th><th scope="col" class="th text-right">Nominal</th><th scope="col" class="th">ID merchant</th><th scope="col" class="th">Catatan</th><th scope="col" class="th">Log pembatalan</th><th scope="col" class="th"><span class="sr-only">Aksi</span></th></tr></thead>
        <tbody>
            @forelse ($unidentified as $mutation)
                <tr>
                    <td class="td">{{ wib_date($mutation->date) }}{{ $mutation->occurred_at ? ', '.wib_time($mutation->occurred_at) : '' }}</td>
                    <td class="td td-num">{{ rupiah($mutation->amount) }}</td>
                    <td class="td">{{ $mutation->merchant_ref ?? '-' }}</td>
                    <td class="td text-[14px] text-ink-2">{{ $mutation->note }}</td>
                    <td class="td text-[14px]">{{ $mutation->auditLog ? '#'.$mutation->auditLog->id.' · '.rupiah($mutation->auditLog->after['total'] ?? 0) : '-' }}</td>
                    <td class="td text-right">
                        @can('reconcile')
                            <x-confirm :action="route('recon.return', $mutation)" title="Tandai dana sudah dikembalikan?" trigger="Dikembalikan" trigger-variant="text" reason="note" reason-label="Catatan (penerima, tanggal transfer)" confirm="Simpan">
                                Gunakan setelah dana diklaim dan ditransfer kembali. Penyelesaian lain diputuskan bersama Dosen Pengawas.
                            </x-confirm>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="wallet" title="Tidak ada dana belum teridentifikasi" /></td></tr>
            @endforelse
        </tbody>
    </x-table>
</x-layouts.app>
