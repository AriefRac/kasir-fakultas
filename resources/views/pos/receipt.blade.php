<x-layouts.app :title="'Struk '.$transaction->number">
    <div class="mx-auto flex max-w-3xl flex-col items-center gap-6 py-4 text-center">
        <span class="flex size-16 items-center justify-center rounded-full bg-success-soft text-success"><x-icon name="check" class="size-8" /></span>
        <div>
            <h1 class="text-[36px] leading-tight font-extrabold">Pembayaran diterima</h1>
            <p class="mt-1 text-ink-2">Transaksi {{ $transaction->number }} tersimpan sebagai LUNAS.</p>
        </div>

        @include('pos.partials.receipt', ['transaction' => $transaction])

        @if ($transaction->overpayment)
            <x-alert tone="info" class="max-w-md text-left">Nominal masuk {{ rupiah($transaction->overpayment->received_amount) }}, kelebihan {{ rupiah($transaction->overpayment->excess_amount) }} dicatat. Catat kontak pembeli agar Admin bisa mentransfernya kembali.</x-alert>
        @endif

        <div class="flex flex-wrap justify-center gap-3">
            @can('use-pos')
                <x-button :href="route('pos.index')" size="xl" icon="plus" class="h-[60px] px-8">Transaksi baru</x-button>
            @endcan
            <x-button variant="secondary" size="xl" :href="route('transactions.index')" class="h-[60px]">Lihat riwayat</x-button>
        </div>
    </div>
</x-layouts.app>
