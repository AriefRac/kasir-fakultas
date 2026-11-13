@php
    $refundable = $transaction->items->filter(fn ($i) => $i->refundableQty() - ($pending[$i->id] ?? 0) > 0);
    $isAdmin = auth()->user()->isAdmin();
@endphp
<x-layouts.app :title="$transaction->number">
    <x-page-header :title="$transaction->number" :subtitle="wib_datetime($transaction->paid_at).' WIB · '.$transaction->cashier->name" :back="route('transactions.index')">
        <x-slot:actions>
            <x-status :value="$transaction->status" />
            @if ($transaction->served_by_admin)<x-chip tone="warning" icon="shield">Dilayani Admin</x-chip>@endif
            @if ($transaction->self_supplied)<x-chip tone="warning" icon="triangle-alert">Barang milik kasir sendiri</x-chip>@endif
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="flex flex-col gap-6">
            <x-card title="Barang" flush>
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr>
                            <th scope="col" class="th">Barang</th>
                            <th scope="col" class="th text-right">Qty</th>
                            <th scope="col" class="th text-right">Harga</th>
                            @if ($canSeeCost)<th scope="col" class="th text-right">Harga beli</th><th scope="col" class="th text-right">Markup</th>@endif
                            <th scope="col" class="th text-right">Subtotal</th>
                            <th scope="col" class="th text-right">Direfund</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transaction->items as $item)
                            <tr>
                                <td class="td"><span class="font-bold">{{ $item->product_name }}</span> <span class="text-ink-3">· {{ $item->showcase_name }}</span> @if ($item->is_cold)<x-cold />@endif</td>
                                <td class="td td-num">{{ $item->qty }}</td>
                                <td class="td td-num">{{ rupiah($item->selling_price) }}</td>
                                @if ($canSeeCost)
                                    <td class="td td-num">{{ rupiah($item->purchase_price) }}</td>
                                    <td class="td td-num">{{ rupiah($item->markup_unit) }}@if ($item->cold_fee)<div class="text-caption font-normal text-ink-3">+ showcase {{ rupiah($item->cold_fee) }}</div>@endif</td>
                                @endif
                                <td class="td td-num">{{ rupiah($item->subtotal) }}</td>
                                <td class="td td-num">{{ $item->qty_refunded ?: '-' }}</td>
                            </tr>
                        @endforeach
                        <tr><td class="td font-bold" colspan="{{ $canSeeCost ? 5 : 3 }}">Total</td><td class="td td-num text-[17px]">{{ rupiah($transaction->total) }}</td><td class="td"></td></tr>
                    </tbody>
                </table>
            </x-card>

            @if ($canRefund && $refundable->isNotEmpty() && $transaction->status !== \App\Enums\TransactionStatus::Unfunded)
                <x-card title="Ajukan refund" subtitle="Penuh atau sebagian per item. Refund harus disetujui Dosen Pengawas.">
                    <form method="POST" action="{{ route('refunds.store', $transaction) }}" x-data="{ qty: {} }">
                        @csrf
                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-left">
                                <thead><tr><th scope="col" class="th">Barang</th><th scope="col" class="th text-right">Bisa direfund</th><th scope="col" class="th w-32">Qty refund</th><th scope="col" class="th">Kembalikan ke stok?</th></tr></thead>
                                <tbody>
                                    @foreach ($refundable as $item)
                                        @php $max = $item->refundableQty() - ($pending[$item->id] ?? 0); @endphp
                                        <tr>
                                            <td class="td">{{ $item->receiptLabel() }}<div class="text-caption text-ink-3">{{ rupiah($item->selling_price) }}/pcs</div></td>
                                            <td class="td td-num">{{ $max }}</td>
                                            <td class="td">
                                                <label class="sr-only" for="rq-{{ $item->id }}">Qty refund {{ $item->product_name }}</label>
                                                <input id="rq-{{ $item->id }}" type="number" min="0" max="{{ $max }}" name="items[{{ $item->id }}][qty]" x-model.number="qty[{{ $item->id }}]" class="form-control h-11">
                                            </td>
                                            <td class="td">
                                                <label class="inline-flex items-center gap-2 text-[15px]"><input type="checkbox" name="items[{{ $item->id }}][restock]" value="1" class="size-5 accent-primary"> Masih layak jual</label>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <x-textarea name="reason" label="Alasan refund" required rows="2" class="mt-4" />
                        <div class="mt-4 flex justify-end"><x-button icon="undo-2">Ajukan refund</x-button></div>
                    </form>
                </x-card>
            @endif

            @if ($transaction->refunds->isNotEmpty())
                <x-card title="Refund">
                    <ul class="divide-y divide-line">
                        @foreach ($transaction->refunds as $refund)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div>
                                    @if (! auth()->user()->isKasir())<a href="{{ route('refunds.show', $refund) }}" class="font-bold text-primary hover:underline">{{ $refund->code }}</a>@else<span class="font-bold">{{ $refund->code }}</span>@endif
                                    <span class="font-bold">· {{ rupiah($refund->total) }}</span>
                                    <p class="text-caption text-ink-3">{{ $refund->reason }} · diajukan {{ $refund->requester->name }}, {{ wib_datetime($refund->created_at) }}</p>
                                </div>
                                <x-status :value="$refund->status" />
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            @endif
        </div>

        <div class="flex flex-col gap-6">
            @include('pos.partials.receipt', ['transaction' => $transaction])

            <x-card title="Pembayaran QRIS">
                <ul class="space-y-3">
                    @foreach ($transaction->payments as $payment)
                        <li class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-bold">{{ rupiah($payment->amount) }} <span class="font-semibold tracking-wide text-ink-2">· ref {{ $payment->reference_number }}</span></p>
                                <p class="text-caption text-ink-3">{{ wib_time($payment->confirmed_at) }}@if ($payment->duplicate_approved_by) · no. ganda diizinkan Admin @endif</p>
                            </div>
                            @unless (auth()->user()->isKasir())<x-status :value="$payment->recon_status" />@endunless
                        </li>
                    @endforeach
                </ul>
                @if ($transaction->overpayment)
                    <div class="mt-4 border-t border-line pt-3 text-[15px]">Kelebihan bayar <b>{{ rupiah($transaction->overpayment->amount) }}</b> · <x-status :value="$transaction->overpayment->status" /></div>
                @endif
            </x-card>

            @if ($isAdmin || auth()->user()->isDosen())
                <x-card title="TANPA_DANA" subtitle="Transaksi LUNAS yang terbukti tanpa dana; kerugian ditanggung pengelola.">
                    @forelse ($transaction->unfundedClaims as $claim)
                        <div class="mb-2 flex items-center justify-between gap-2 text-[15px]"><span><b>{{ rupiah($claim->amount) }}</b> · {{ $claim->reason }}</span><x-status :value="$claim->status" /></div>
                    @empty
                        <p class="text-[15px] text-ink-3">Tidak ada usulan.</p>
                    @endforelse
                    @if ($isAdmin && $transaction->status !== \App\Enums\TransactionStatus::Unfunded)
                        <form method="POST" action="{{ route('unfunded.store', $transaction) }}" class="mt-4 space-y-3 border-t border-line pt-4">
                            @csrf
                            <x-input name="amount" label="Nominal tanpa dana" money :value="$transaction->total - $transaction->approvedUnfundedAmount()" hint="Boleh sebagian jika dana masuk kurang." />
                            <x-textarea name="reason" label="Alasan" rows="2" required />
                            <x-button variant="soft" size="sm" icon="send">Usulkan ke Dosen</x-button>
                        </form>
                    @endif
                </x-card>
            @endif
        </div>
    </div>
</x-layouts.app>
