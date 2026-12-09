@php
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
            @if ($transaction->note)
                <x-alert tone="info" title="Catatan kasir">{{ $transaction->note }}</x-alert>
            @endif
            <x-card title="Barang" flush>
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr>
                            <th scope="col" class="th">Barang</th>
                            <th scope="col" class="th text-right">Qty</th>
                            <th scope="col" class="th text-right">Harga</th>
                            @if ($canSeeCost)<th scope="col" class="th text-right">Hak supplier</th><th scope="col" class="th text-right">Komisi</th>@endif
                            <th scope="col" class="th text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transaction->items as $item)
                            <tr>
                                <td class="td"><span class="font-bold">{{ $item->product_name }}</span> <span class="text-ink-3">· {{ $item->showcase_name }}</span> @if ($item->is_cold)<x-cold />@endif</td>
                                <td class="td td-num">{{ $item->qty }}</td>
                                <td class="td td-num">{{ rupiah($item->final_selling_price) }}</td>
                                @if ($canSeeCost)
                                    <td class="td td-num">{{ rupiah($item->supplier_net_unit) }}</td>
                                    <td class="td td-num">{{ rupiah($item->commission_unit) }}@if ($item->cold_fee)<div class="text-caption font-normal text-ink-3">+ showcase {{ rupiah($item->cold_fee) }}</div>@endif</td>
                                @endif
                                <td class="td td-num">{{ rupiah($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                        <tr><td class="td font-bold" colspan="{{ $canSeeCost ? 5 : 3 }}">Total</td><td class="td td-num text-[17px]">{{ rupiah($transaction->total) }}</td></tr>
                    </tbody>
                </table>
            </x-card>

        </div>

        <div class="flex flex-col gap-6">
            @include('pos.partials.receipt', ['transaction' => $transaction])

            <x-card title="Pembayaran QRIS">
                <ul class="space-y-3">
                    @foreach ($transaction->payments as $payment)
                        <li class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-bold">{{ rupiah($payment->amount) }}</p>
                                <p class="text-caption text-ink-3">{{ wib_time($payment->confirmed_at) }}</p>
                            </div>
                            @unless (auth()->user()->isKasir())<x-status :value="$payment->recon_status" />@endunless
                        </li>
                    @endforeach
                </ul>
                @if ($transaction->overpayment)
                    <div class="mt-4 border-t border-line pt-3 text-[15px]">Kelebihan bayar <b>{{ rupiah($transaction->overpayment->excess_amount) }}</b> dari {{ rupiah($transaction->overpayment->received_amount) }} · <x-status :value="$transaction->overpayment->status" /></div>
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
