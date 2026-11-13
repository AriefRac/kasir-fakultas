<x-layouts.app title="Pencairan Jumat">
    <x-page-header title="Pencairan Jumat" subtitle="Draf dibuat otomatis Jumat 00.05 WIB untuk periode Jumat–Kamis. Disetujui Dosen Pengawas.">
        <x-slot:actions>
            @can('manage-payouts')
                <form method="POST" action="{{ route('payouts.generate') }}">@csrf<x-button icon="refresh-cw">Buat/perbarui draf terakhir</x-button></form>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-card title="Periode berjalan" :subtitle="wib_datetime($running['starts_at']).' sampai '.wib_datetime($running['ends_at']).' WIB'" class="mb-6">
        @include('payouts.partials.stages', ['period' => null])
        <p class="mt-3 text-caption text-ink-3">Transaksi periode ini masuk draf setelah cutoff, asalkan tanggalnya sudah direkonsiliasi.</p>
    </x-card>

    <x-table caption="Daftar periode pencairan">
        <thead>
            <tr>
                <th scope="col" class="th">Kode</th>
                <th scope="col" class="th">Periode</th>
                <th scope="col" class="th">Tanggal bayar</th>
                <th scope="col" class="th text-right">Ke supplier</th>
                <th scope="col" class="th text-right">Pendapatan pengelola</th>
                <th scope="col" class="th">Invarian</th>
                <th scope="col" class="th">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($periods as $period)
                <tr>
                    <td class="td"><a href="{{ route('payouts.show', $period) }}" class="font-bold text-primary hover:underline">{{ $period->code }}</a></td>
                    <td class="td whitespace-nowrap">{{ wib_date($period->starts_at) }} – {{ wib_date($period->ends_at) }}</td>
                    <td class="td">{{ wib_date($period->pay_date) }}</td>
                    <td class="td td-num">{{ rupiah($period->supplier_total) }}</td>
                    <td class="td td-num">{{ rupiah($period->managerPayout?->net) }}</td>
                    <td class="td">
                        @if (($period->summary['balanced'] ?? false))<x-chip tone="success">Seimbang</x-chip>@else<x-chip tone="danger">Tidak seimbang</x-chip>@endif
                    </td>
                    <td class="td"><x-status :value="$period->status" /></td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="calendar-days" title="Belum ada periode pencairan">Draf pertama dibuat otomatis Jumat 00.05, atau tekan "Buat/perbarui draf terakhir".</x-empty></td></tr>
            @endforelse
        </tbody>
    </x-table>
    {{ $periods->links() }}
</x-layouts.app>
