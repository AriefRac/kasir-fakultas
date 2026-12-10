@php
    $isKasir = auth()->user()->isKasir();
    $descriptions = [
        'LAP-01' => $isKasir ? 'Transaksi yang Anda layani: item, showcase, harga jual akhir, total, status.' : 'Per transaksi dan item dengan harga jual akhir, bisa difilter per kasir.',
        'LAP-02' => 'Per produk/supplier: harga jual dasar, komisi, biaya dingin, lalu dikurangi MDR, TANPA_DANA, ganti rugi opname, biaya transfer.',
        'LAP-03' => 'Per penerima dengan rekening/e-wallet, cek invarian, penyesuaian, rekening berubah, dan tanda tangan.',
        'LAP-04' => 'Slip per supplier: penjualan dasar, potongan komisi, hak bersih, penyesuaian, diterima.',
        'LAP-08' => 'Transaksi vs mutasi: cocok, tanpa mutasi, dana belum teridentifikasi, dan tanda LAP-08.',
        'LAP-09' => 'Isi audit log (CSV saja).',
    ];
@endphp
<x-layouts.app title="Laporan">
    <x-page-header title="Laporan" subtitle="Unduh PDF untuk dibagikan atau CSV untuk diolah di Excel." />

    <div class="grid gap-4 [grid-template-columns:repeat(auto-fit,minmax(min(420px,100%),1fr))]">
        @foreach ($catalog as $code => $def)
            <x-card :title="$code.' · '.$def['title']" :subtitle="$descriptions[$code] ?? null">
                <form method="GET" action="{{ route('reports.download', $code) }}" class="grid gap-4 sm:grid-cols-2" x-data="{ format: 'pdf' }">
                    @if (in_array('from', $def['filters'], true))
                        <x-input name="from" type="date" label="Dari" :value="today()->startOfMonth()->toDateString()" :id="$code.'-from'" />
                        <x-input name="to" type="date" label="Sampai" :value="today()->toDateString()" :id="$code.'-to'" />
                    @endif
                    @if (in_array('cashier', $def['filters'], true) && ! $isKasir)
                        <x-select name="cashier" label="Kasir" :options="$cashiers" placeholder="Semua kasir" :id="$code.'-cashier'" class="sm:col-span-2" />
                    @endif
                    @if (in_array('period', $def['filters'], true))
                        <x-select name="period" label="Periode pencairan" :options="$periods" placeholder="Pilih periode" required :id="$code.'-period'" />
                    @endif
                    @if (in_array('supplier', $def['filters'], true))
                        <x-select name="supplier" label="Supplier" :options="$suppliers" placeholder="Pilih supplier" required :id="$code.'-supplier'" />
                    @endif
                    @if (in_array('action', $def['filters'], true))
                        <x-select name="action" label="Aksi" :options="$actions" placeholder="Semua aksi" :id="$code.'-action'" class="sm:col-span-2" />
                    @endif
                    <div class="flex flex-wrap items-end gap-2 sm:col-span-2">
                        @if (empty($def['csvOnly']))
                            <x-button name="format" value="pdf" icon="download">Unduh PDF</x-button>
                        @endif
                        <x-button name="format" value="csv" variant="secondary" icon="download">Unduh CSV</x-button>
                    </div>
                </form>
            </x-card>
        @endforeach
    </div>
    <p class="mt-4 text-caption text-ink-3">CSV memakai UTF-8 dengan BOM, pemisah dari pengaturan, angka tanpa pemisah ribuan, dan tanggal ISO. Laporan pencairan untuk periode yang belum disetujui diberi watermark DRAF.</p>
</x-layouts.app>
