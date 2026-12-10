@php
    $closed = $day->status === \App\Enums\ReconDayStatus::Closed;
    $editable = $canEdit && ! $closed;
    $unreconciled = $payments->whereIn('recon_status', [\App\Enums\ReconStatus::Unreconciled, \App\Enums\ReconStatus::NeedsReview])->count();
    $candidates = $mutations->whereIn('status', [\App\Enums\MutationStatus::Unidentified, \App\Enums\MutationStatus::NeedsReview]);
@endphp
<x-layouts.app :title="'Rekonsiliasi '.wib_date($day->date)">
    <x-page-header :title="'Rekonsiliasi '.\App\Support\Wib::dayName($day->date).', '.wib_date($day->date)" :back="route('recon.index')">
        <x-slot:actions>
            <x-status :value="$day->status" />
            @if ($canEdit)
                @if ($closed)
                    <x-confirm :action="route('recon.reopen', $day->date->toDateString())" title="Buka lagi tanggal ini?" trigger="Buka lagi" trigger-variant="secondary" trigger-size="md" confirm="Buka lagi">
                        Hanya bisa jika tanggal ini belum masuk pencairan yang diajukan.
                    </x-confirm>
                @else
                    <x-confirm :action="route('recon.close', $day->date->toDateString())" title="Tutup tanggal ini?" trigger="Tutup hari" trigger-variant="primary" trigger-size="md" confirm="Tutup hari" reason="note" reason-label="Catatan (opsional)" :reason-required="false">
                        Semua pembayaran harus sudah berstatus Cocok atau Transaksi tanpa mutasi, dan tidak ada mutasi yang perlu tinjauan. Total merchant opsional.
                    </x-confirm>
                @endif
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6 grid gap-4 [grid-template-columns:repeat(auto-fit,minmax(min(220px,100%),1fr))]">
        <x-kpi icon="receipt" label="Total sistem (pembayaran LUNAS)" :value="rupiah($day->system_total)" :note="$payments->count().' pembayaran'" />
        <x-kpi icon="qr-code" label="Total merchant" :value="$day->merchant_total === null ? 'Belum diisi' : rupiah($day->merchant_total)" note="Dari aplikasi/portal merchant" tone="teal" />
        <x-kpi icon="calculator" label="Selisih" :value="$day->difference() === null ? '-' : rupiah($day->difference())" :note="$day->difference() === 0 ? 'Seimbang' : 'Merchant − sistem'" :tone="$day->difference() ? 'warning' : 'neutral'" />
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="flex flex-col gap-6">
            <x-card title="Pembayaran" :subtitle="$unreconciled ? $unreconciled.' belum dicek atau perlu tinjauan' : 'Semua sudah dicek'" flush>
                <x-slot:actions>
                    @if ($editable && $unreconciled > 0)
                        <x-confirm :action="route('recon.match-all', $day->date->toDateString())" title="Jalankan pencocokan otomatis?" trigger="Cocokkan otomatis" confirm="Jalankan">
                            Pembayaran dipasangkan dengan mutasi GoPay bernominal sama yang waktunya berdekatan. Kelompok yang jumlahnya tidak seimbang ditandai Perlu tinjauan.
                        </x-confirm>
                    @endif
                </x-slot:actions>
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr>
                            <th scope="col" class="th">Waktu</th>
                            <th scope="col" class="th">Transaksi</th>
                            <th scope="col" class="th text-right">Nominal</th>
                            <th scope="col" class="th">Status</th>
                            <th scope="col" class="th"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $payment)
                            @php $trx = $payment->transaction; @endphp
                            <tr>
                                <td class="td whitespace-nowrap">{{ wib_time($payment->confirmed_at) }}</td>
                                <td class="td">
                                    <a href="{{ route('transactions.show', $trx) }}" class="font-bold whitespace-nowrap text-primary hover:underline">{{ $trx->number }}</a>
                                    <div class="text-caption text-ink-3">{{ $trx->cashier->name }}</div>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @if ($trx->served_by_admin)<x-chip tone="warning" icon="shield">Dilayani Admin</x-chip>@endif
                                        @if ($trx->self_supplied)<x-chip tone="warning" icon="triangle-alert">Barang sendiri</x-chip>@endif
                                        @if ($trx->status === \App\Enums\TransactionStatus::Unfunded)<x-status :value="$trx->status" />@endif
                                    </div>
                                </td>
                                <td class="td td-num">{{ rupiah($payment->amount) }}@if ($payment->mutation && $payment->mutation->amount !== $payment->amount)<div class="text-caption font-normal text-danger">masuk {{ rupiah($payment->mutation->amount) }}</div>@endif</td>
                                <td class="td"><x-status :value="$payment->recon_status" />@if ($payment->recon_note)<div class="mt-1 text-caption text-ink-3">{{ $payment->recon_note }}</div>@endif</td>
                                <td class="td">
                                    @if ($editable)
                                        <div class="flex justify-end gap-1" x-data="{ open: false }">
                                            @if (in_array($payment->recon_status, [\App\Enums\ReconStatus::Unreconciled, \App\Enums\ReconStatus::NeedsReview], true))
                                                @if ($candidates->isNotEmpty())
                                                    <x-confirm :action="route('recon.payment', $payment)" title="Cocokkan dengan mutasi" trigger="Cocokkan" trigger-variant="soft" :fields="['action' => 'match']" reason="note" reason-label="Catatan (wajib jika nominal berbeda)" :reason-required="false" confirm="Cocokkan">
                                                        <span class="block">Pilih mutasi GoPay untuk pembayaran {{ rupiah($payment->amount) }} pukul {{ wib_time($payment->confirmed_at) }}. Kekurangan dana bisa diusulkan sebagai TANPA_DANA.</span>
                                                        <label class="form-label mt-3" for="mut-{{ $payment->id }}">Mutasi</label>
                                                        <x-select-shell :button-id="'mut-'.$payment->id">
                                                        <select id="mut-{{ $payment->id }}-native" name="mutation_id" x-ref="native" class="select-native" tabindex="-1" aria-hidden="true" required>
                                                            @foreach ($candidates->sortBy(fn ($m) => [$m->amount !== $payment->amount, $m->occurred_at]) as $candidate)
                                                                <option value="{{ $candidate->id }}">{{ rupiah($candidate->amount) }}{{ $candidate->occurred_at ? ' · '.wib_time($candidate->occurred_at) : '' }}{{ $candidate->merchant_ref ? ' · '.$candidate->merchant_ref : '' }}{{ $candidate->amount !== $payment->amount ? ' · nominal beda' : '' }}</option>
                                                            @endforeach
                                                        </select>
                                                        </x-select-shell>
                                                    </x-confirm>
                                                @endif
                                                <x-confirm :action="route('recon.payment', $payment)" title="Tandai tanpa mutasi?" variant="danger" trigger="Tanpa mutasi" trigger-variant="text" :fields="['action' => 'no_mutation']" reason="note" reason-label="Catatan pemeriksaan" confirm="Tandai">
                                                    Transaksi ditahan dari pencairan sampai cocok atau TANPA_DANA disetujui Dosen.
                                                </x-confirm>
                                            @else
                                                <form method="POST" action="{{ route('recon.payment', $payment) }}">@csrf<input type="hidden" name="action" value="reset"><x-button variant="text" size="sm">Reset</x-button></form>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-empty icon="qr-code" title="Tidak ada pembayaran di tanggal ini">Isi total merchant Rp0 lalu tutup hari.</x-empty></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-card>

            <x-card title="Mutasi belum terhubung" subtitle="Mutasi GoPay yang belum dipasangkan. Dana tanpa transaksi tidak dicairkan dan bukan pendapatan pengelola.">
                @forelse ($mutations as $mutation)
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-2 text-[15px] last:border-0">
                        <span><b>{{ rupiah($mutation->amount) }}</b> {{ $mutation->occurred_at ? '· '.wib_time($mutation->occurred_at) : '' }} {{ $mutation->merchant_ref ? '· ref '.$mutation->merchant_ref : '' }} <span class="text-ink-3">{{ $mutation->note }}</span>@if ($mutation->auditLog) <span class="text-caption text-ink-3">· merujuk log pembatalan #{{ $mutation->auditLog->id }}</span>@endif</span>
                        <x-status :value="$mutation->status" />
                    </div>
                @empty
                    <p class="text-[15px] text-ink-3">Belum ada.</p>
                @endforelse

                @if ($editable)
                    <form method="POST" action="{{ route('recon.unidentified', $day->date->toDateString()) }}" class="mt-4 grid gap-4 border-t border-line pt-4 sm:grid-cols-2">
                        @csrf
                        <x-input name="amount" label="Nominal" money required />
                        <x-input name="time" type="time" label="Jam (opsional)" />
                        <x-input name="merchant_ref" label="ID transaksi merchant (opsional)" />
                        <x-select name="audit_log_id" label="Cocok dengan log pembatalan?" :options="$cancellations->mapWithKeys(fn ($log) => [$log->id => '#'.$log->id.' · '.wib_time($log->created_at).' · '.rupiah($log->after['total'] ?? 0).' · '.($log->user?->name ?? '-')])" placeholder="Tidak ada" />
                        <x-input name="note" label="Catatan" class="sm:col-span-2" />
                        <div class="sm:col-span-2"><x-button variant="soft" icon="plus">Catat mutasi tanpa transaksi</x-button></div>
                    </form>
                @endif
            </x-card>
        </div>

        <div class="flex flex-col gap-6">
            @if ($editable)
                <x-card title="Total harian merchant">
                    <form method="POST" action="{{ route('recon.merchant-total', $day->date->toDateString()) }}" class="space-y-3">
                        @csrf
                        <x-input name="merchant_total" label="Total dari aplikasi merchant" :value="$day->merchant_total" money required hint="Boleh Rp0 untuk hari tanpa transaksi." />
                        <x-button variant="soft" size="sm">Simpan total</x-button>
                    </form>
                </x-card>
            @endif

            <x-card title="Log pembatalan kasir hari ini" subtitle="Untuk mencocokkan dana tanpa transaksi (FR-REK-08).">
                @forelse ($cancellations as $log)
                    <div class="border-b border-line py-2 text-[15px] last:border-0">
                        <p><b>{{ rupiah($log->after['total'] ?? 0) }}</b> · {{ wib_time($log->created_at) }} · {{ $log->user?->name }}</p>
                        <p class="text-caption text-ink-3">#{{ $log->id }} · {{ $log->after['reason'] ?? '' }}</p>
                    </div>
                @empty
                    <p class="text-[15px] text-ink-3">Tidak ada pembatalan setelah Bayar.</p>
                @endforelse
                <x-button variant="text" size="sm" class="mt-2" :href="route('audit.cancellations', ['from' => $day->date->toDateString(), 'to' => $day->date->toDateString()])">Buka log pembatalan</x-button>
            </x-card>

            @if ($closed)
                <x-alert tone="success">Ditutup oleh {{ $day->closer?->name }}, {{ wib_datetime($day->closed_at) }}.{{ $day->note ? ' '.$day->note : '' }}</x-alert>
            @endif
        </div>
    </div>
</x-layouts.app>
