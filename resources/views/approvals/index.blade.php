@php
    $tabs = [
        'refund' => ['Refund', 'undo-2'],
        'payout' => ['Pencairan', 'calendar-days'],
        'unfunded' => ['Tanpa dana', 'circle-alert'],
        'markup' => ['Markup', 'percent'],
        'opname' => ['Opname Admin', 'clipboard-check'],
        'account' => ['Akun Dosen', 'user-plus'],
        'bank' => ['Rekening', 'landmark'],
    ];
    $total = collect($items)->sum(fn ($c) => $c->count());
@endphp
<x-layouts.app title="Persetujuan">
    <x-page-header title="Persetujuan" :subtitle="$total ? $total.' menunggu keputusan Anda.' : 'Tidak ada yang menunggu keputusan.'" />

    <nav aria-label="Jenis persetujuan" class="mb-6 flex flex-wrap gap-2">
        @foreach ($tabs as $key => [$label, $icon])
            @php $active = $tab === $key; $count = $items[$key]->count(); @endphp
            <a href="{{ route('approvals.index', ['tab' => $key]) }}" @if ($active) aria-current="page" @endif
               @class(['inline-flex h-11 items-center gap-2 rounded-full px-4 text-[15px] font-bold', 'bg-primary text-white' => $active, 'border border-line-chip bg-surface text-ink' => ! $active])>
                <x-dynamic-component :component="'lucide-'.$icon" class="size-4" aria-hidden="true" /> {{ $label }}
                @if ($count)<span @class(['inline-flex h-6 min-w-6 items-center justify-center rounded-full px-1.5 text-caption', 'bg-white text-primary' => $active, 'bg-warning-soft text-warning' => ! $active])>{{ $count }}</span>@endif
            </a>
        @endforeach
    </nav>

    <div class="flex flex-col gap-4">
        @switch($tab)
            @case('refund')
                @forelse ($items['refund'] as $refund)
                    <x-card>
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="text-[18px] font-extrabold">{{ rupiah($refund->total) }} <span class="text-[15px] font-semibold text-ink-2">· {{ $refund->code }} · {{ $refund->transaction->number }}</span></p>
                                <p class="mt-1 text-[15px]">{{ $refund->items->map(fn ($l) => $l->transactionItem->receiptLabel().' ×'.$l->qty.($l->restock ? ' (kembali ke stok)' : ''))->implode(', ') }}</p>
                                <p class="mt-1 text-[15px] text-ink-2">Alasan: {{ $refund->reason }}</p>
                                <p class="mt-1 text-caption text-ink-3">Diajukan {{ $refund->requester->name }}, {{ wib_datetime($refund->created_at) }}</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <x-button variant="secondary" size="sm" :href="route('refunds.show', $refund)">Detail</x-button>
                                <x-confirm :action="route('refunds.decide', $refund)" title="Setujui refund {{ rupiah($refund->total) }}?" trigger="Setujui" trigger-variant="primary" :fields="['decision' => 'approve']" confirm="Setujui" reason="note" reason-label="Catatan (opsional)" :reason-required="false">Porsi supplier, markup, dan biaya showcase ikut dibatalkan.</x-confirm>
                                <x-confirm :action="route('refunds.decide', $refund)" title="Tolak refund?" variant="danger" trigger="Tolak" :fields="['decision' => 'reject']" confirm="Tolak" reason="note" reason-label="Alasan penolakan">Pembeli tidak menerima pengembalian dana.</x-confirm>
                            </div>
                        </div>
                    </x-card>
                @empty
                    <x-card><x-empty icon="undo-2" title="Tidak ada refund yang menunggu" /></x-card>
                @endforelse
                @break

            @case('payout')
                @forelse ($items['payout'] as $period)
                    <x-card>
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="text-[18px] font-extrabold">{{ $period->code }} <span class="text-[15px] font-semibold text-ink-2">· {{ rupiah($period->summary['supplier_payable'] ?? 0) }} ke supplier</span></p>
                                <p class="mt-1 text-[15px] text-ink-2">{{ wib_date($period->starts_at) }} – {{ wib_date($period->ends_at) }} · pendapatan pengelola {{ rupiah($period->summary['manager_income'] ?? 0) }}</p>
                                <p class="mt-1 text-caption text-ink-3">Diajukan {{ $period->submitter?->name }}, {{ wib_datetime($period->submitted_at) }}</p>
                            </div>
                            <x-button :href="route('payouts.show', $period)" icon="arrow-right">Tinjau & putuskan</x-button>
                        </div>
                    </x-card>
                @empty
                    <x-card><x-empty icon="calendar-days" title="Tidak ada pencairan yang diajukan" /></x-card>
                @endforelse
                @break

            @case('unfunded')
                @forelse ($items['unfunded'] as $claim)
                    <x-card>
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="text-[18px] font-extrabold">{{ rupiah($claim->amount) }} <span class="text-[15px] font-semibold text-ink-2">dari {{ rupiah($claim->transaction->total) }} · {{ $claim->transaction->number }}</span></p>
                                <p class="mt-1 text-[15px] text-ink-2">Alasan: {{ $claim->reason }}</p>
                                <p class="mt-1 text-caption text-ink-3">Ref {{ $claim->transaction->referenceNumbers() }} · diusulkan {{ $claim->proposer->name }}, {{ wib_datetime($claim->created_at) }}</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <x-button variant="secondary" size="sm" :href="route('transactions.show', $claim->transaction)">Transaksi</x-button>
                                <x-confirm :action="route('approvals.unfunded', $claim)" title="Setujui TANPA_DANA {{ rupiah($claim->amount) }}?" trigger="Setujui" trigger-variant="primary" :fields="['decision' => 'approve']" confirm="Setujui" reason="note" reason-label="Catatan (opsional)" :reason-required="false">Supplier tetap menerima haknya; kerugian ditanggung pengelola. Stok tidak kembali.</x-confirm>
                                <x-confirm :action="route('approvals.unfunded', $claim)" title="Tolak usulan?" variant="danger" trigger="Tolak" :fields="['decision' => 'reject']" confirm="Tolak" reason="note" reason-label="Alasan penolakan">Transaksi tetap ditahan dari pencairan sampai cocok.</x-confirm>
                            </div>
                        </div>
                    </x-card>
                @empty
                    <x-card><x-empty icon="circle-alert" title="Tidak ada usulan TANPA_DANA" /></x-card>
                @endforelse
                @break

            @case('markup')
                @forelse ($items['markup'] as $req)
                    <x-card>
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="text-[18px] font-extrabold">{{ \App\Support\Money::bpToPercent((int) $req->old_value) }} → {{ \App\Support\Money::bpToPercent((int) $req->new_value) }}</p>
                                <p class="mt-1 text-[15px] text-ink-2">Alasan: {{ $req->reason ?? '-' }}</p>
                                <p class="mt-1 text-caption text-ink-3">Diajukan {{ $req->requester->name }}, {{ wib_datetime($req->created_at) }}</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <x-confirm :action="route('approvals.markup', $req)" title="Setujui markup {{ \App\Support\Money::bpToPercent((int) $req->new_value) }}?" trigger="Setujui" trigger-variant="primary" :fields="['decision' => 'approve']" confirm="Setujui" reason="note" reason-label="Catatan (opsional)" :reason-required="false">Harga jual semua penempatan dihitung ulang dan berlaku sejak sekarang. Transaksi lama tidak berubah.</x-confirm>
                                <x-confirm :action="route('approvals.markup', $req)" title="Tolak perubahan markup?" variant="danger" trigger="Tolak" :fields="['decision' => 'reject']" confirm="Tolak" reason="note" reason-label="Alasan penolakan">Markup tetap seperti sekarang.</x-confirm>
                            </div>
                        </div>
                    </x-card>
                @empty
                    <x-card><x-empty icon="percent" title="Tidak ada pengajuan markup" /></x-card>
                @endforelse
                @break

            @case('opname')
                @forelse ($items['opname'] as $opname)
                    @php $loss = $opname->lines->where('difference', '<', 0)->sum(fn ($l) => -$l->difference * $l->purchase_price_snapshot); @endphp
                    <x-card>
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="text-[18px] font-extrabold">{{ $opname->code }} <span class="text-[15px] font-semibold text-ink-2">· {{ $opname->showcase->name }}</span></p>
                                <p class="mt-1 text-[15px] text-ink-2">{{ $opname->lines->where('difference', '!=', 0)->count() }} baris selisih · nilai selisih minus {{ rupiah($loss) }}</p>
                                <p class="mt-1 text-caption text-ink-3">Diinput Admin {{ $opname->counter->name }}, {{ wib_datetime($opname->created_at) }}</p>
                            </div>
                            <x-button :href="route('stock.opnames.show', $opname)" icon="arrow-right">Tinjau & putuskan</x-button>
                        </div>
                    </x-card>
                @empty
                    <x-card><x-empty icon="clipboard-check" title="Tidak ada opname Admin yang menunggu" /></x-card>
                @endforelse
                @break

            @case('account')
                @forelse ($items['account'] as $candidate)
                    <x-card>
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="text-[18px] font-extrabold">{{ $candidate->name }}</p>
                                <p class="mt-1 text-[15px] text-ink-2">{{ $candidate->username }} · NIDN/NIP {{ $candidate->identity_number }}</p>
                                <p class="mt-1 text-caption text-ink-3">Dibuat {{ wib_datetime($candidate->created_at) }}</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <x-confirm :action="route('approvals.dosen', $candidate)" title="Serahkan peran Dosen Pengawas?" variant="danger" trigger="Setujui serah terima" trigger-variant="primary" :fields="['decision' => 'approve']" confirm="Setujui & nonaktifkan akun saya" reason="note" reason-label="Catatan (opsional)" :reason-required="false">
                                    Akun {{ $candidate->name }} menjadi Dosen Pengawas aktif, dan akun Anda otomatis nonaktif. Anda akan keluar.
                                </x-confirm>
                                <x-confirm :action="route('approvals.dosen', $candidate)" title="Tolak akun Dosen baru?" variant="danger" trigger="Tolak" :fields="['decision' => 'reject']" confirm="Tolak" reason="note" reason-label="Alasan penolakan">Akun dinonaktifkan.</x-confirm>
                            </div>
                        </div>
                    </x-card>
                @empty
                    <x-card><x-empty icon="user-plus" title="Tidak ada akun Dosen baru" /></x-card>
                @endforelse
                @break

            @case('bank')
                @forelse ($items['bank'] as $correction)
                    <x-card>
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="text-[18px] font-extrabold">{{ $correction->payout->supplier?->name }} <span class="text-[15px] font-semibold text-ink-2">· {{ $correction->payout->period->code }}</span></p>
                                <p class="mt-1 text-[15px]">{{ $correction->payout->bank_name }} {{ $correction->payout->account_number }} → <b>{{ $correction->bank_name }} {{ $correction->account_number }} a.n. {{ $correction->account_holder }}</b></p>
                                <p class="mt-1 text-[15px] text-ink-2">Alasan: {{ $correction->reason }}</p>
                                <p class="mt-1 text-caption text-ink-3">Diajukan {{ $correction->requester->name }}, {{ wib_datetime($correction->created_at) }}</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <x-confirm :action="route('approvals.bank-correction', $correction)" title="Setujui koreksi rekening?" trigger="Setujui" trigger-variant="primary" :fields="['decision' => 'approve']" confirm="Setujui" reason="note" reason-label="Catatan (opsional)" :reason-required="false">Nominal tidak berubah, jadi pencairan tidak perlu diajukan ulang.</x-confirm>
                                <x-confirm :action="route('approvals.bank-correction', $correction)" title="Tolak koreksi rekening?" variant="danger" trigger="Tolak" :fields="['decision' => 'reject']" confirm="Tolak" reason="note" reason-label="Alasan penolakan">Rekening tetap seperti snapshot saat disetujui.</x-confirm>
                            </div>
                        </div>
                    </x-card>
                @empty
                    <x-card><x-empty icon="landmark" title="Tidak ada koreksi rekening" /></x-card>
                @endforelse
                @break
        @endswitch
    </div>
</x-layouts.app>
