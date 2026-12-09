@php $canSeeCost = Gate::allows('view-cost'); $loss = $opname->lines->where('difference', '<', 0)->sum(fn ($l) => -$l->difference * $l->purchase_price_snapshot); @endphp
<x-layouts.app :title="'Opname '.$opname->code">
    <x-page-header :title="'Opname '.$opname->code" :subtitle="$opname->showcase->name.' · diinput '.$opname->counter->name.' ('.$opname->counter_role->label().'), '.wib_datetime($opname->created_at)" :back="route('stock.opnames.index')">
        <x-slot:actions><x-status :value="$opname->status" /></x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <x-table caption="Baris opname">
            <thead>
                <tr>
                    <th scope="col" class="th">Produk</th>
                    <th scope="col" class="th text-right">Sistem</th>
                    <th scope="col" class="th text-right">Fisik</th>
                    <th scope="col" class="th text-right">Selisih</th>
                    @if ($canSeeCost)<th scope="col" class="th text-right">Nilai kehilangan</th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach ($opname->lines as $line)
                    <tr>
                        <td class="td font-bold">{{ $line->placement->product->name }}</td>
                        <td class="td td-num">{{ $line->system_qty }}</td>
                        <td class="td td-num">{{ $line->counted_qty }}</td>
                        <td class="td td-num">
                            @if ($line->difference < 0)<x-chip tone="danger">{{ $line->difference }}</x-chip>@elseif ($line->difference > 0)<span>+{{ $line->difference }}</span>@else<span class="text-ink-3">0</span>@endif
                        </td>
                        @if ($canSeeCost)<td class="td td-num">{{ $line->difference < 0 ? rupiah(-$line->difference * $line->purchase_price_snapshot) : '-' }}</td>@endif
                    </tr>
                @endforeach
            </tbody>
        </x-table>

        <div class="flex flex-col gap-4">
            @if ($canSeeCost)
                <x-kpi icon="wallet" label="Nilai selisih minus (hak supplier)" :value="rupiah($loss)" note="Dibayar ke supplier dan mengurangi pendapatan pengelola saat pencairan." tone="teal" />
            @endif
            @if ($opname->note)<x-card title="Catatan"><p class="text-[15px]">{{ $opname->note }}</p></x-card>@endif
            @if ($opname->approver)
                <x-card title="Keputusan">
                    <p class="text-[15px]">{{ $opname->status->label() }} oleh <b>{{ $opname->approver->name }}</b>, {{ wib_datetime($opname->approved_at) }}</p>
                    @if ($opname->decision_note)<p class="mt-2 text-[15px] text-ink-2">{{ $opname->decision_note }}</p>@endif
                </x-card>
            @endif
            @if ($canDecide)
                <x-card title="Putuskan opname">
                    <p class="mb-4 text-[15px] text-ink-2">Jika disetujui, selisih diterapkan ke stok.</p>
                    <div class="flex flex-wrap gap-2">
                        <x-confirm :action="route('stock.opnames.decide', $opname)" title="Setujui opname {{ $opname->code }}?" trigger="Setujui" trigger-variant="primary" trigger-size="md" :fields="['decision' => 'approve']" confirm="Setujui" reason="note" reason-label="Catatan (opsional)" :reason-required="false">
                            Stok setiap barang disesuaikan sebesar selisihnya.
                        </x-confirm>
                        <x-confirm :action="route('stock.opnames.decide', $opname)" title="Tolak opname?" variant="danger" trigger="Tolak" trigger-size="md" :fields="['decision' => 'reject']" confirm="Tolak" reason="note" reason-label="Alasan penolakan">
                            Stok tidak berubah. Penginput bisa mengulang opname.
                        </x-confirm>
                    </div>
                </x-card>
            @elseif ($opname->status === \App\Enums\OpnameStatus::Submitted)
                <x-alert tone="warning">Menunggu persetujuan {{ $opname->approverRole() === \App\Enums\Role::Dosen ? 'Dosen Pengawas' : 'Admin' }}. Penginput tidak bisa menyetujui opname miliknya sendiri.</x-alert>
            @endif
        </div>
    </div>
</x-layouts.app>
