@php $max = max(1, $week->max('total')); @endphp
<x-layouts.app title="Dashboard">
    <x-page-header title="Ringkasan hari ini" :subtitle="\App\Support\Wib::dayName(now()).', '.wib_date(now())">
        <x-slot:actions>
            @can('use-pos')<x-button :href="route('pos.index')" icon="shopping-cart">Buka kasir</x-button>@endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6 grid gap-4 [grid-template-columns:repeat(auto-fit,minmax(min(220px,100%),1fr))]">
        <x-kpi icon="wallet" label="Omzet" :value="rupiah($omzet)" note="Total QRIS LUNAS hari ini" tone="primary" />
        <x-kpi icon="percent" label="Markup" :value="rupiah($markup)" :note="'Biaya showcase '.rupiah($cold)" tone="teal" />
        <x-kpi icon="receipt" label="Transaksi lunas" :value="$count" note="Hari ini" />
        <x-kpi icon="calendar-days" label="Pencairan terakhir" :value="$period?->code ?? '-'" :note="$period ? $period->status->label() : 'Belum ada'" tone="neutral" />
    </div>

    <div class="grid gap-6 [grid-template-columns:repeat(auto-fit,minmax(min(420px,100%),1fr))]">
        <x-card title="Omzet 7 hari terakhir">
            <ul class="space-y-3">
                @foreach ($week as $day)
                    <li class="grid grid-cols-[88px_1fr_96px] items-center gap-3 text-[14px]">
                        <span class="text-ink-2">{{ \App\Support\Wib::dayName($day['date']) }} {{ $day['date']->day }}</span>
                        <span class="h-2.5 rounded-r bg-teal" style="width: {{ max(2, round($day['total'] / $max * 100)) }}%" aria-hidden="true"></span>
                        <span class="text-right font-bold">{{ rupiah($day['total']) }}</span>
                    </li>
                @endforeach
            </ul>
        </x-card>

        <x-card title="Perlu ditindaklanjuti">
            <ul class="divide-y divide-line">
                @foreach ($todos as [$label, $value, $url, $icon])
                    <li>
                        <a href="{{ $url }}" class="flex items-center justify-between gap-3 py-3 hover:text-primary">
                            <span class="flex items-center gap-3"><x-dynamic-component :component="'lucide-'.$icon" class="size-5 text-ink-3" aria-hidden="true" /> {{ $label }}</span>
                            @if ($value > 0)<x-chip tone="warning">{{ $value }}</x-chip>@else<x-chip tone="success">0</x-chip>@endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-card>

        <x-card title="Produk terlaris hari ini">
            @forelse ($topProducts as $p)
                <div class="flex items-center justify-between gap-3 border-b border-line py-2 last:border-0">
                    <span><b>{{ $p->product_name }}</b> <span class="text-ink-3">· {{ $p->showcase_name }}{{ $p->is_cold ? ' (dingin)' : '' }}</span></span>
                    <span class="text-right"><b>{{ $p->qty }}</b> <span class="text-caption text-ink-3">· {{ rupiah($p->amount) }}</span></span>
                </div>
            @empty
                <x-empty icon="tag" title="Belum ada penjualan hari ini" />
            @endforelse
        </x-card>

        <x-card title="Rekap kasir hari ini">
            <x-slot:actions><x-button variant="text" size="sm" :href="route('cashier-recap')">Lihat semua</x-button></x-slot:actions>
            @forelse ($cashiers as $row)
                <div class="flex items-center justify-between gap-3 border-b border-line py-2 last:border-0">
                    <span class="flex items-center gap-2"><b>{{ $row->cashier->name }}</b> <x-role-chip :user="$row->cashier" /></span>
                    <span class="text-right"><b>{{ rupiah($row->amount) }}</b> <span class="text-caption text-ink-3">· {{ $row->trx }} trx</span></span>
                </div>
            @empty
                <x-empty icon="users-round" title="Belum ada transaksi hari ini" />
            @endforelse
        </x-card>
    </div>
</x-layouts.app>
