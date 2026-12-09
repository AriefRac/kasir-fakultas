{{-- Struk di layar (FR-POS-07): tanpa komisi/hak supplier. Lebar 320px, radius 4, teks 13px. --}}
<div class="w-full max-w-[320px] rounded-[4px] border border-line bg-surface p-5 text-left text-caption shadow-lg" aria-label="Struk {{ $transaction->number }}">
    <div class="text-center">
        <p class="font-display text-[14px] font-extrabold tracking-[0.01em] text-sidebar uppercase">Inkubasi FST</p>
        <p class="text-ink-3">{{ app(\App\Services\Settings::class)->get('merchant_name') ?: 'Kasir titip jual FST' }}</p>
    </div>
    <div class="my-3 border-t border-dashed border-line-input"></div>
    <dl class="space-y-0.5">
        <div class="flex justify-between gap-2"><dt class="text-ink-3">No.</dt><dd class="font-bold">{{ $transaction->number }}</dd></div>
        <div class="flex justify-between gap-2"><dt class="text-ink-3">Waktu</dt><dd>{{ wib_date($transaction->paid_at) }}, {{ wib_time($transaction->paid_at) }}</dd></div>
        <div class="flex justify-between gap-2"><dt class="text-ink-3">Kasir</dt><dd>{{ $transaction->cashier->name }}</dd></div>
    </dl>
    <div class="my-3 border-t border-dashed border-line-input"></div>
    <ul class="space-y-2">
        @foreach ($transaction->items as $item)
            <li>
                <p class="font-bold">{{ $item->receiptLabel() }}</p>
                <p class="flex justify-between gap-2 text-ink-2"><span>{{ $item->qty }} × {{ \App\Support\Money::number($item->final_selling_price) }}</span><span class="font-bold text-ink">{{ \App\Support\Money::number($item->subtotal) }}</span></p>
            </li>
        @endforeach
    </ul>
    <div class="my-3 border-t border-dashed border-line-input"></div>
    <div class="flex items-end justify-between"><span class="font-bold">Total QRIS</span><span class="text-[18px] font-extrabold">{{ rupiah($transaction->total) }}</span></div>
    @foreach ($transaction->payments as $payment)
        <div class="mt-1 flex justify-between gap-2 text-ink-2"><span>Pembayaran QRIS {{ $loop->iteration }}</span><span>{{ rupiah($payment->amount) }}</span></div>
    @endforeach
    <div class="my-3 border-t border-dashed border-line-input"></div>
    <p class="text-center text-ink-3">Terima kasih. Dana usaha Fakultas Sains dan Teknologi.</p>
</div>
