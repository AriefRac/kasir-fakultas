{{-- Ringkasan satu impor CSV GoPay Merchant (FR-REK-02, design §8.1). Fungsional saja; gaya mengikuti komponen yang ada. --}}
<x-layouts.app :title="'Impor '.$import->original_name">
    <x-page-header :title="'Impor CSV: '.$import->original_name" :subtitle="'Diimpor '.wib_date($import->created_at).' oleh '.($import->importer?->name ?? '-').($import->date_from ? ' · rentang '.wib_date($import->date_from).' – '.wib_date($import->date_to) : '')" :back="route('recon.index')" />

    <div class="mb-6 grid gap-4 [grid-template-columns:repeat(auto-fit,minmax(min(180px,100%),1fr))]">
        <x-kpi icon="file-text" label="Baris dibaca" :value="$import->rows_total" note="Tanpa baris judul" />
        <x-kpi icon="plus" label="Mutasi baru" :value="$import->rows_new" note="Status awal: belum teridentifikasi" tone="teal" />
        <x-kpi icon="copy" label="Duplikat" :value="$import->rows_duplicate" note="Sudah pernah diimpor" />
        <x-kpi icon="triangle-alert" label="Dilewati" :value="$import->rows_skipped" note="Status gagal atau tidak valid" :tone="$import->rows_skipped ? 'warning' : 'neutral'" />
    </div>

    @if ($closedDates->isNotEmpty())
        <x-alert tone="warning" title="Hari sudah ditutup" class="mb-6">
            Mutasi baru di tanggal {{ $closedDates->map(fn ($date) => wib_date($date))->implode(', ') }} tidak diproses pencocokan. Buka ulang hari itu untuk memprosesnya.
        </x-alert>
    @endif

    @if ($import->skip_reasons)
        <x-card title="Baris yang dilewati" class="mb-6">
            <ul class="text-[15px]">
                @foreach ($import->skip_reasons as $skip)
                    <li class="border-b border-line py-1.5 last:border-0">Baris {{ $skip['line'] }}: <span class="text-ink-2">{{ $skip['reason'] }}</span></li>
                @endforeach
            </ul>
        </x-card>
    @endif

    <x-table caption="Mutasi baru dari impor ini">
        <thead>
            <tr>
                <th scope="col" class="th">Waktu (WIB)</th>
                <th scope="col" class="th text-right">Nominal</th>
                <th scope="col" class="th text-right">MDR</th>
                <th scope="col" class="th">ID merchant</th>
                <th scope="col" class="th">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($mutations as $mutation)
                <tr>
                    <td class="td"><a href="{{ route('recon.show', $mutation->date->toDateString()) }}" class="text-primary hover:underline">{{ wib_date($mutation->date) }}</a>{{ $mutation->occurred_at ? ', '.wib_time($mutation->occurred_at) : '' }}</td>
                    <td class="td td-num">{{ rupiah($mutation->amount) }}</td>
                    <td class="td td-num">{{ $mutation->mdr_fee === null ? '-' : rupiah($mutation->mdr_fee) }}</td>
                    <td class="td">{{ $mutation->merchant_ref ?? '-' }}</td>
                    <td class="td"><x-status :value="$mutation->status" /></td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty icon="wallet" title="Tidak ada mutasi baru dari impor ini" /></td></tr>
            @endforelse
        </tbody>
    </x-table>
</x-layouts.app>
