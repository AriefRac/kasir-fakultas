@php
    $s = $period->summary ?? [];
    $isAdmin = auth()->user()->isAdmin();
    $draft = $period->isDraft();
    $locked = $period->isLocked();
    $manager = $period->managerPayout;
@endphp
<x-layouts.app :title="'Pencairan '.$period->code">
    <x-page-header :title="'Pencairan '.$period->code" :subtitle="wib_datetime($period->starts_at).' – '.wib_datetime($period->ends_at).' WIB · dibayar '.wib_date($period->pay_date)" :back="route('payouts.index')">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" :href="route('reports.download', ['LAP-03', 'period' => $period->id, 'format' => 'pdf'])" icon="download">LAP-03 PDF</x-button>
            <x-button variant="secondary" size="sm" :href="route('reports.download', ['LAP-03', 'period' => $period->id, 'format' => 'csv'])" icon="download">CSV</x-button>
            @if ($isAdmin && $draft)
                <form method="POST" action="{{ route('payouts.recalculate', $period) }}">@csrf<x-button variant="secondary" size="sm" icon="refresh-cw">Hitung ulang</x-button></form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-card class="mb-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            @include('payouts.partials.stages', ['period' => $period])
            <x-status :value="$period->status" />
        </div>
        @if ($period->rejection_note && $draft)
            <x-alert tone="danger" class="mt-4" title="Ditolak Dosen Pengawas">{{ $period->rejection_note }}</x-alert>
        @endif
        @if ($period->approved_at)
            <p class="mt-3 text-[15px] text-ink-2">Disetujui <b>{{ $period->approver?->name }}</b>, {{ wib_datetime($period->approved_at) }}.@if ($period->decision_note) Catatan: “{{ $period->decision_note }}”@endif @if ($period->has_conflict)<x-chip tone="warning" class="ml-1">Konflik kepentingan</x-chip>@endif</p>
        @elseif ($period->submitted_at)
            <p class="mt-3 text-[15px] text-ink-2">Diajukan {{ $period->submitter?->name }}, {{ wib_datetime($period->submitted_at) }}.</p>
        @endif
    </x-card>

    <div class="mb-6 grid gap-4 [grid-template-columns:repeat(auto-fit,minmax(min(220px,100%),1fr))]">
        <x-kpi icon="store" label="Dibayar ke supplier" :value="rupiah($s['supplier_payable'] ?? 0)" :note="$period->supplierPayouts->where('payable', '>', 0)->count().' penerima'" tone="teal" />
        <x-kpi icon="percent" label="Markup bersih" :value="rupiah($s['markup_net'] ?? 0)" note="Setelah refund" tone="teal" />
        <x-kpi icon="map-pin" label="Biaya showcase bersih" :value="rupiah($s['cold_net'] ?? 0)" note="Tambahan harga per showcase" tone="neutral" />
        <x-kpi icon="wallet" label="Pendapatan pengelola" :value="rupiah($s['manager_income'] ?? 0)" :note="'Setelah MDR, TANPA_DANA, kehilangan stok'" tone="primary" />
    </div>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="flex flex-col gap-6">
            <x-card title="Rincian per supplier" flush>
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr>
                            <th scope="col" class="th">Supplier</th>
                            <th scope="col" class="th">Rekening</th>
                            <th scope="col" class="th text-right">Hak</th>
                            <th scope="col" class="th text-right">Refund</th>
                            <th scope="col" class="th text-right">Penyesuaian</th>
                            <th scope="col" class="th text-right">Saldo terbawa</th>
                            <th scope="col" class="th text-right">Diterima</th>
                            <th scope="col" class="th">Transfer</th>
                        </tr>
                    </thead>
                        @forelse ($period->supplierPayouts as $payout)
                            @php $bank = $locked ? ($payout->account_number ? mask_account($payout->account_number, $payout->bank_name) : '-') : ($payout->supplier->bankAccount?->masked() ?? 'Belum ada'); @endphp
                            <tbody x-data="{ open: false }">
                            <tr>
                                <td class="td">
                                    <button type="button" class="text-left font-bold text-primary hover:underline" @click="open = !open" :aria-expanded="open">{{ $payout->supplier->name }}</button>
                                    <div class="text-caption text-ink-3">{{ $payout->supplier->code }}</div>
                                </td>
                                <td class="td whitespace-nowrap">{{ $bank }} @if ($payout->bank_changed)<x-chip tone="warning" class="ml-1">Rekening berubah</x-chip>@endif</td>
                                <td class="td td-num">{{ rupiah($payout->gross) }}</td>
                                <td class="td td-num">{{ $payout->deductions ? rupiah(-$payout->deductions) : '-' }}</td>
                                <td class="td td-num">{{ $payout->adjustments ? rupiah($payout->adjustments) : '-' }}</td>
                                <td class="td td-num">{{ $payout->carried_in ? rupiah($payout->carried_in) : '-' }}</td>
                                <td class="td td-num text-[16px]">{{ rupiah($payout->payable) }}@if ($payout->carried_out < 0)<div class="text-caption font-normal text-danger">terbawa {{ rupiah($payout->carried_out) }}</div>@endif</td>
                                <td class="td">
                                    @if ($locked && $payout->payable > 0)
                                        <x-status :value="$payout->status" />
                                        @if ($payout->transfer_fee)<div class="text-caption text-ink-3">biaya {{ rupiah($payout->transfer_fee) }}</div>@endif
                                        @if ($payout->proof_path)<a class="block text-caption font-bold text-primary hover:underline" href="{{ route('payouts.proof', $payout) }}">Bukti</a>@endif
                                    @elseif ($locked)
                                        <span class="text-caption text-ink-3">Rp0, tidak ditransfer</span>
                                    @else
                                        <span class="text-caption text-ink-3">Menunggu persetujuan</span>
                                    @endif
                                </td>
                            </tr>
                            <tr x-show="open" x-cloak>
                                <td colspan="8" class="border-b border-line bg-page px-4 py-3">
                                    <ul class="space-y-1 text-[14px]">
                                        @foreach ($payout->lines as $line)
                                            <li class="flex justify-between gap-3"><span class="text-ink-2"><span class="font-semibold text-ink">{{ $line->source->label() }}</span> · {{ $line->description }}</span><span class="font-bold whitespace-nowrap">{{ rupiah($line->amount) }}</span></li>
                                        @endforeach
                                    </ul>
                                    @if ($isAdmin && $locked && $payout->payable > 0 && $payout->status !== \App\Enums\PayoutStatus::Paid)
                                        <form method="POST" action="{{ route('payouts.transfer', $payout) }}" enctype="multipart/form-data" class="mt-4 grid gap-3 rounded-control border border-line bg-surface p-4 sm:grid-cols-2">
                                            @csrf
                                            <p class="font-bold sm:col-span-2">Catat transfer {{ rupiah($payout->payable) }} ke {{ $payout->account_number ? $payout->bank_name.' '.$payout->account_number.' a.n. '.$payout->account_holder : 'rekening belum ada' }}</p>
                                            <x-select name="status" label="Hasil" :options="['paid' => 'Berhasil', 'failed' => 'Gagal']" />
                                            <x-input name="paid_at" type="datetime-local" label="Waktu transfer" :value="now()->format('Y-m-d\TH:i')" />
                                            <x-input name="transfer_fee" label="Biaya transfer" money value="0" hint="Ditanggung pengelola." />
                                            <div><label class="form-label" for="proof-{{ $payout->id }}">Bukti transfer</label><input id="proof-{{ $payout->id }}" type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="form-control pt-2.5"></div>
                                            <div class="sm:col-span-2"><x-button size="sm" icon="upload">Simpan transfer</x-button></div>
                                        </form>
                                    @endif
                                    @if ($isAdmin && $locked && $payout->corrections->where('status', \App\Enums\RequestStatus::Requested)->isEmpty())
                                        <details class="mt-3">
                                            <summary class="cursor-pointer text-[14px] font-bold text-primary">Ajukan koreksi rekening</summary>
                                            <form method="POST" action="{{ route('payouts.bank-correction', $payout) }}" class="mt-3 grid gap-3 sm:grid-cols-3">
                                                @csrf
                                                <x-input name="bank_name" label="Bank" required />
                                                <x-input name="account_number" label="Nomor rekening" required />
                                                <x-input name="account_holder" label="Atas nama" required />
                                                <x-input name="reason" label="Alasan" required class="sm:col-span-3" />
                                                <div class="sm:col-span-3"><x-button variant="soft" size="sm" icon="send">Ajukan ke Dosen</x-button></div>
                                            </form>
                                        </details>
                                    @endif
                                    @foreach ($payout->corrections as $correction)
                                        <p class="mt-2 text-caption text-ink-2">Koreksi ke {{ $correction->bank_name }} {{ $correction->account_number }} · <x-status :value="$correction->status" /></p>
                                    @endforeach
                                    <div class="mt-3"><x-button variant="text" size="sm" :href="route('reports.download', ['LAP-04', 'period' => $period->id, 'supplier' => $payout->supplier_id, 'format' => 'pdf'])" icon="download">Slip LAP-04</x-button></div>
                                </td>
                            </tr>
                            </tbody>
                        @empty
                            <tbody><tr><td colspan="8"><x-empty icon="store" title="Belum ada penerima">Belum ada transaksi yang cocok di periode ini.</x-empty></td></tr></tbody>
                        @endforelse
                        <tbody>
                        @if ($manager)
                            <tr class="bg-page">
                                <td class="td font-bold" colspan="2">Pengelola (dana usaha)</td>
                                <td class="td td-num">{{ rupiah($manager->gross) }}</td>
                                <td class="td td-num">{{ $manager->deductions ? rupiah(-$manager->deductions) : '-' }}</td>
                                <td class="td td-num">{{ $manager->adjustments ? rupiah($manager->adjustments) : '-' }}</td>
                                <td class="td td-num">-</td>
                                <td class="td td-num text-[16px]">{{ rupiah($manager->net) }}</td>
                                <td class="td text-caption text-ink-3">Tidak ditransfer</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </x-card>

            <x-card title="Penyesuaian manual" subtitle="Alasan wajib. Tetap ada saat draf dihitung ulang. Lawannya mengurangi/menambah pendapatan pengelola.">
                @forelse ($period->adjustments as $adjustment)
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-2 last:border-0">
                        <div class="text-[15px]"><b>{{ $adjustment->supplier->name }}</b> · <span class="font-bold">{{ rupiah($adjustment->amount) }}</span><p class="text-caption text-ink-3">{{ $adjustment->reason }} · {{ $adjustment->creator->name }}</p></div>
                        @if ($isAdmin && $draft)
                            <form method="POST" action="{{ route('payouts.adjustments.destroy', $adjustment) }}">@csrf @method('DELETE')<x-button variant="text" size="sm">Hapus</x-button></form>
                        @endif
                    </div>
                @empty
                    <p class="text-[15px] text-ink-3">Tidak ada penyesuaian.</p>
                @endforelse
                @if ($isAdmin && $draft)
                    <form method="POST" action="{{ route('payouts.adjustments.store', $period) }}" class="mt-4 grid gap-3 border-t border-line pt-4 sm:grid-cols-2">
                        @csrf
                        <x-select name="supplier_id" label="Supplier" :options="$suppliers" placeholder="Pilih supplier" required />
                        <x-select name="direction" label="Jenis" :options="['plus' => 'Koreksi (menambah)', 'minus' => 'Potongan (mengurangi)']" />
                        <x-input name="amount" label="Nominal" money required />
                        <x-input name="reason" label="Alasan" required />
                        <div class="sm:col-span-2"><x-button variant="soft" size="sm" icon="plus">Tambah penyesuaian</x-button></div>
                    </form>
                @endif
            </x-card>
        </div>

        <div class="flex flex-col gap-6">
            <x-card title="Cek sebelum diajukan">
                <ul class="space-y-3 text-[15px]">
                    <li class="flex items-start gap-2">
                        @if (empty($unclosed))<x-lucide-check class="mt-0.5 size-5 text-success" aria-hidden="true" /><span>Semua tanggal sudah direkonsiliasi</span>
                        @else<x-lucide-circle-alert class="mt-0.5 size-5 text-danger" aria-hidden="true" /><span>{{ count($unclosed) }} tanggal belum ditutup: {{ collect($unclosed)->map(fn ($d) => wib_date($d))->implode(', ') }} <a href="{{ route('recon.index') }}" class="font-bold text-primary hover:underline">Rekonsiliasi</a></span>@endif
                    </li>
                    <li class="flex items-start gap-2">
                        @if ($s['balanced'] ?? false)<x-lucide-check class="mt-0.5 size-5 text-success" aria-hidden="true" /><span>Invarian seimbang</span>
                        @else<x-lucide-circle-alert class="mt-0.5 size-5 text-danger" aria-hidden="true" /><span>Invarian tidak seimbang</span>@endif
                    </li>
                    <li class="flex items-start gap-2"><x-lucide-receipt class="mt-0.5 size-5 text-ink-3" aria-hidden="true" /><span>{{ $s['transactions'] ?? 0 }} transaksi masuk · {{ $held ?? ($s['held'] ?? 0) }} ditahan (belum cocok)</span></li>
                    <li class="flex items-start gap-2"><x-lucide-triangle-alert class="mt-0.5 size-5 text-ink-3" aria-hidden="true" /><span>{{ $s['flagged'] ?? 0 }} transaksi ditandai LAP-08 · {{ $s['unfunded_count'] ?? 0 }} TANPA_DANA</span></li>
                </ul>
                <dl class="mt-4 space-y-1 border-t border-line pt-3 text-[14px]">
                    <div class="flex justify-between"><dt class="text-ink-2">QRIS masuk (bersih)</dt><dd class="font-bold">{{ rupiah($s['qris_in'] ?? 0) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-2">− Refund keluar</dt><dd class="font-bold">{{ rupiah($s['refunds_out'] ?? 0) }}</dd></div>
                    <div class="flex justify-between border-t border-line pt-1"><dt class="font-bold">Dana tersedia</dt><dd class="font-bold">{{ rupiah($s['left'] ?? 0) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-2">Supplier + pengelola + saldo terbawa</dt><dd class="font-bold">{{ rupiah($s['right'] ?? 0) }}</dd></div>
                    @if (($s['mdr'] ?? 0) || ($s['unfunded'] ?? 0) || ($s['stock_loss'] ?? 0))
                        <div class="pt-2 text-caption text-ink-3">MDR {{ rupiah($s['mdr'] ?? 0) }} · TANPA_DANA {{ rupiah($s['unfunded'] ?? 0) }} · kehilangan stok {{ rupiah($s['stock_loss'] ?? 0) }}</div>
                    @endif
                </dl>
                @if ($isAdmin && $draft)
                    <form method="POST" action="{{ route('payouts.submit', $period) }}" class="mt-4">@csrf<x-button class="w-full" icon="send">Ajukan ke Dosen</x-button></form>
                @endif
            </x-card>

            @can('decide-payout', $period)
                <x-card title="Keputusan Dosen Pengawas">
                    @if ($conflict)
                        <x-alert tone="warning" class="mb-4" title="Konflik kepentingan">Anda juga penerima di periode ini. Anda tetap dapat menyetujui, tetapi catatan wajib diisi dan tampil di LAP-03.</x-alert>
                    @endif
                    <p class="mb-4 text-[15px] text-ink-2">Dosen tidak mengubah angka; hanya menyetujui atau menolak dengan catatan. Setelah disetujui, angka dan rekening terkunci.</p>
                    <div class="flex flex-wrap gap-2">
                        <x-confirm :action="route('payouts.decide', $period)" title="Setujui {{ $period->code }}?" trigger="Setujui" trigger-variant="primary" trigger-size="md" :fields="['decision' => 'approve']" confirm="Setujui pencairan" reason="note" :reason-label="$conflict ? 'Catatan (wajib)' : 'Catatan (opsional)'" :reason-required="$conflict">
                            Total ke supplier {{ rupiah($s['supplier_payable'] ?? 0) }}. Rekening penerima dikunci sebagai snapshot.
                        </x-confirm>
                        <x-confirm :action="route('payouts.decide', $period)" title="Tolak {{ $period->code }}?" variant="danger" trigger="Tolak" trigger-size="md" :fields="['decision' => 'reject']" confirm="Tolak" reason="note" reason-label="Alasan penolakan">
                            Draf kembali ke Admin untuk diperbaiki.
                        </x-confirm>
                    </div>
                </x-card>
            @endcan
        </div>
    </div>
</x-layouts.app>
