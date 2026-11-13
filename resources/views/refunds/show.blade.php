<x-layouts.app :title="'Refund '.$refund->code">
    <x-page-header :title="'Refund '.$refund->code" :subtitle="'Transaksi '.$refund->transaction->number.' · kasir '.$refund->transaction->cashier->name" :back="route('refunds.index')">
        <x-slot:actions><x-status :value="$refund->status" /></x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="flex flex-col gap-6">
            <x-card title="Item direfund" flush>
                <table class="w-full border-collapse text-left">
                    <thead><tr><th scope="col" class="th">Barang</th><th scope="col" class="th text-right">Qty</th><th scope="col" class="th text-right">Harga jual</th><th scope="col" class="th text-right">Nilai</th><th scope="col" class="th">Kembali ke stok</th></tr></thead>
                    <tbody>
                        @foreach ($refund->items as $line)
                            <tr>
                                <td class="td">{{ $line->transactionItem->receiptLabel() }}</td>
                                <td class="td td-num">{{ $line->qty }}</td>
                                <td class="td td-num">{{ rupiah($line->transactionItem->selling_price) }}</td>
                                <td class="td td-num">{{ rupiah($line->amount) }}</td>
                                <td class="td">{{ $line->restock ? 'Ya, layak jual' : 'Tidak' }}</td>
                            </tr>
                        @endforeach
                        <tr><td class="td font-bold" colspan="3">Total dikembalikan ke pembeli</td><td class="td td-num text-[17px]">{{ rupiah($refund->total) }}</td><td class="td"></td></tr>
                    </tbody>
                </table>
            </x-card>
            <x-card title="Alasan">
                <p class="text-[15px]">{{ $refund->reason }}</p>
                <p class="mt-2 text-caption text-ink-3">Diajukan {{ $refund->requester->name }}, {{ wib_datetime($refund->created_at) }} WIB</p>
            </x-card>
        </div>

        <div class="flex flex-col gap-6">
            @if ($refund->decider)
                <x-card title="Keputusan Dosen">
                    <p class="text-[15px]">{{ $refund->status === \App\Enums\RefundStatus::Rejected ? 'Ditolak' : 'Disetujui' }} oleh <b>{{ $refund->decider->name }}</b>, {{ wib_datetime($refund->decided_at) }}</p>
                    @if ($refund->decision_note)<p class="mt-2 text-[15px] text-ink-2">{{ $refund->decision_note }}</p>@endif
                </x-card>
            @endif

            @can('decide-refund', $refund)
                <x-card title="Putuskan refund">
                    <p class="mb-4 text-[15px] text-ink-2">Porsi supplier, markup, dan biaya showcase untuk unit ini ikut dibatalkan di pencairan.</p>
                    <div class="flex flex-wrap gap-2">
                        <x-confirm :action="route('refunds.decide', $refund)" title="Setujui refund {{ rupiah($refund->total) }}?" trigger="Setujui" trigger-variant="primary" trigger-size="md" :fields="['decision' => 'approve']" confirm="Setujui refund" reason="note" reason-label="Catatan (opsional)" :reason-required="false">
                            Stok kembali untuk item yang ditandai layak jual.
                        </x-confirm>
                        <x-confirm :action="route('refunds.decide', $refund)" title="Tolak refund?" variant="danger" trigger="Tolak" trigger-size="md" :fields="['decision' => 'reject']" confirm="Tolak refund" reason="note" reason-label="Alasan penolakan">
                            Pembeli tidak menerima pengembalian dana.
                        </x-confirm>
                    </div>
                </x-card>
            @endcan

            @if ($refund->status === \App\Enums\RefundStatus::Approved && auth()->user()->isAdmin())
                <x-card title="Catat transfer ke pembeli">
                    <form method="POST" action="{{ route('refunds.pay', $refund) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div>
                            <label for="proof" class="form-label">Bukti transfer</label>
                            <input id="proof" type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="form-control pt-2.5" required>
                            @error('proof')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <x-button icon="upload">Simpan bukti transfer</x-button>
                    </form>
                </x-card>
            @endif

            @if ($refund->status === \App\Enums\RefundStatus::Paid)
                <x-card title="Transfer">
                    <p class="text-[15px]">Ditransfer oleh <b>{{ $refund->payer?->name }}</b>, {{ wib_datetime($refund->paid_at) }}</p>
                    <x-button variant="secondary" size="sm" class="mt-3" :href="route('refunds.proof', $refund)" icon="download">Unduh bukti</x-button>
                </x-card>
            @endif
        </div>
    </div>

    <x-alert tone="info" class="mt-6">Refund yang disetujui sebelum draf pencairan diajukan masuk ke draf itu; setelahnya menjadi penyesuaian negatif di periode berikutnya.</x-alert>
</x-layouts.app>
