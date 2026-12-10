@php
    $user = auth()->user();
    $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    /* Ringkas nominal untuk label sumbu: Rp12 rb, Rp1,5 jt, Rp2 M */
    $compactRupiah = function (int $amount): string {
        foreach ([1_000_000_000 => 'M', 1_000_000 => 'jt', 1_000 => 'rb'] as $unit => $suffix) {
            if ($amount >= $unit) {
                return 'Rp'.rtrim(rtrim(number_format($amount / $unit, 1, ',', '.'), '0'), ',').' '.$suffix;
            }
        }

        return 'Rp'.$amount;
    };

    /* Sumbu Y: 4 langkah "bulat" (1, 2, 2.5, 5 × 10^n) */
    $monthMax = max(1, (int) $months->max('total'));
    $rawStep = $monthMax / 4;
    $magnitude = 10 ** floor(log10($rawStep));
    $niceStep = collect([1, 2, 2.5, 5, 10])->first(fn ($n) => $n * $magnitude >= $rawStep) * $magnitude;
    $axisMax = max(4, (int) ceil($niceStep * 4));
    $ticks = collect(range(4, 0))->map(fn ($i) => (int) round($axisMax / 4 * $i));

    $yearTotal = (int) $months->sum('total');
    $yearTotalText = rupiah($yearTotal);
    $current = $months->last();

    $salesTotal = max(1, (int) $showcaseSales->sum('amount'));
@endphp
<x-layouts.app title="Dashboard">
    {{-- Banner ungu --}}
    <section class="on-dark rounded-panel bg-brand-600 p-4 text-white sm:p-6" aria-labelledby="dashboard-greeting">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <h1 id="dashboard-greeting" class="flex items-center gap-2 text-[26px] leading-tight font-semibold tracking-[-0.02em] sm:text-[32px]">
                    {{ $greeting }}, {{ \Illuminate\Support\Str::of($user->name)->before(' ') }}
                    <x-icon name="sparkles" class="size-6 shrink-0 text-amber-light sm:size-7" />
                </h1>
                <p class="mt-1 text-[15px] text-white/90">
                    {{ \App\Support\Wib::dayName(now()) }}, {{ wib_date(now()) }} · Ringkasan omzet, komisi, dan transaksi {{ \Illuminate\Support\Str::lower($selectedPeriod->label()) }}.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                {{-- Pilih periode: menu tautan bergaya kartu (bukan <select> bawaan browser) --}}
                <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
                    <button type="button" class="inline-flex h-11 items-center gap-2 rounded-control bg-surface pr-3 pl-4 text-[15px] font-semibold text-ink shadow-soft hover:bg-brand-50 focus-visible:ring-4 focus-visible:ring-white/40 focus-visible:outline-none"
                            @click="open = !open" :aria-expanded="open" aria-haspopup="true" aria-controls="period-menu">
                        <span class="sr-only">Periode ringkasan:</span> {{ $selectedPeriod->label() }}
                        <x-icon name="chevron-down" class="size-4 text-ink-2 transition-transform duration-150" x-bind:class="open && 'rotate-180'" />
                    </button>
                    <ul id="period-menu" data-period-menu x-show="open" x-cloak x-transition.duration.150ms
                        class="absolute top-full left-0 z-20 mt-2 w-52 rounded-2xl border border-line bg-surface p-1.5 text-ink shadow-pop">
                        @foreach (\App\Enums\DashboardPeriod::cases() as $option)
                            @php $isSelected = $option === $selectedPeriod; @endphp
                            <li>
                                <a href="{{ route('dashboard', ['period' => $option->value]) }}"
                                   @if ($isSelected) aria-current="true" @endif
                                   @class([
                                       'flex h-10 items-center justify-between gap-2 rounded-control px-3 text-[15px]',
                                       'bg-primary-soft font-semibold text-primary' => $isSelected,
                                       'font-medium text-ink hover:bg-page' => ! $isSelected,
                                   ])>
                                    {{ $option->label() }}
                                    @if ($isSelected)<x-icon name="check" class="size-4" />@endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <a href="{{ route('reports.index') }}" class="inline-flex h-11 items-center gap-2 rounded-control bg-surface px-4 text-[15px] font-semibold text-ink shadow-soft hover:bg-brand-50">
                    <x-icon name="download" class="size-[18px]" /> Ekspor
                </a>
                @can('use-pos')
                    <a href="{{ route('pos.index') }}" class="inline-flex h-11 items-center gap-2 rounded-control border border-white/40 px-4 text-[15px] font-semibold text-white hover:bg-white/10">
                        <x-icon name="shopping-cart" class="size-[18px]" /> Buka kasir
                    </a>
                @endcan
            </div>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card icon="wallet" tone="violet" :value="rupiah($omzet)" note="Total QRIS lunas" label="Omzet" :href="route('transactions.index')" />
            <x-stat-card icon="percent" tone="green" :value="rupiah($commission)" :note="'Biaya showcase '.rupiah($cold)" label="Komisi" :href="route('reports.index')" />
            <x-stat-card icon="receipt" tone="rose" :value="number_format($count, 0, ',', '.')" :note="$count > 0 ? 'Rata-rata '.rupiah(intdiv($omzet, $count)) : 'Belum ada transaksi'" label="Transaksi lunas" :href="route('transactions.index')" />
            <x-stat-card icon="calendar-days" tone="sky" :value="$period?->code ?? '-'" :note="$period ? $period->status->label() : 'Belum ada'" label="Pencairan terakhir" :href="$period ? route('payouts.show', $period) : route('payouts.index')" />
        </div>
    </section>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
        {{-- Tren omzet 12 bulan: bar chart HTML/CSS --}}
        <x-card title="Omzet 12 bulan terakhir" x-data="{ selected: {{ $months->count() - 1 }} }">
            <x-slot:actions>
                <ul class="flex items-center gap-4 text-[13px] text-ink-2" aria-label="Keterangan grafik">
                    <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-primary" aria-hidden="true"></span> Dipilih</li>
                    <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-line-chip" aria-hidden="true"></span> Bulan lain</li>
                </ul>
            </x-slot:actions>

            <p class="-mt-2 text-[40px] leading-none font-bold tracking-[-0.03em] tabular-nums sm:text-[48px]">{{ $yearTotalText }}</p>
            <p class="mt-1 text-caption text-ink-3">Total omzet {{ $monthNames[$months->first()['month']->month - 1] }} {{ $months->first()['month']->year }} – {{ $monthNames[$current['month']->month - 1] }} {{ $current['month']->year }}</p>

            <div class="relative mt-8 h-64">
                {{-- Gridline putus-putus + label sumbu Y --}}
                @foreach ($ticks as $i => $tick)
                    <div class="absolute inset-x-0 flex items-center gap-3" aria-hidden="true" style="top: {{ $i * 25 }}%">
                        <span class="w-14 shrink-0 -translate-y-1/2 text-right text-[12px] whitespace-nowrap text-ink-3">{{ $compactRupiah($tick) }}</span>
                        <span class="-translate-y-1/2 flex-1 border-t border-dashed border-line-chip"></span>
                    </div>
                @endforeach

                {{-- Batang --}}
                <div class="absolute inset-y-0 right-0 left-17 flex items-end justify-between gap-1 sm:gap-2.5">
                    @foreach ($months as $row)
                        @php
                            $index = $loop->index;
                            $isCurrent = $loop->last;
                            $height = $row['total'] > 0 ? max(4, $row['total'] / $axisMax * 100) : 2;
                            $monthLabel = $monthNames[$row['month']->month - 1].' '.$row['month']->year;
                        @endphp
                        <button type="button"
                                class="group relative flex h-full min-w-0 flex-1 cursor-pointer items-end justify-center rounded-[10px] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                @click="selected = {{ $index }}"
                                :aria-pressed="(selected === {{ $index }}).toString()"
                                aria-label="{{ $monthLabel }}: {{ rupiah($row['total']) }}">
                            <span x-show="selected === {{ $index }}" @if (! $isCurrent) x-cloak @endif
                                  @class([
                                      'pointer-events-none absolute z-10 -translate-y-full rounded-lg bg-primary px-2 py-1 text-[12px] font-semibold whitespace-nowrap text-white shadow-soft',
                                      'left-1/2 -translate-x-1/2' => $index > 1 && $index < $months->count() - 2,
                                      'left-0' => $index <= 1,
                                      'right-0' => $index >= $months->count() - 2,
                                  ])
                                  style="bottom: calc({{ $height }}% + 10px)">
                                {{ $monthLabel }} · {{ rupiah($row['total']) }}
                                <span @class([
                                    'absolute top-full -ml-1 border-x-4 border-t-4 border-x-transparent border-t-primary',
                                    'left-1/2' => $index > 1 && $index < $months->count() - 2,
                                    'left-4' => $index <= 1,
                                    'right-3' => $index >= $months->count() - 2,
                                ])></span>
                            </span>
                            <span class="block w-full max-w-11 rounded-[10px] transition-colors"
                                  :class="selected === {{ $index }} ? 'bg-primary' : 'bg-neutral-soft bg-stripes group-hover:bg-primary-line'"
                                  style="height: {{ $height }}%"></span>
                        </button>
                    @endforeach
                </div>
            </div>
            <div class="mt-2 ml-17 flex justify-between gap-1 sm:gap-2.5" aria-hidden="true">
                @foreach ($months as $row)
                    <span @class([
                        'min-w-0 flex-1 text-center text-[12px]',
                        'max-sm:invisible' => ($loop->remaining % 2) === 1,
                    ]) :class="selected === {{ $loop->index }} ? 'font-semibold text-ink' : 'text-ink-3'">{{ $monthNames[$row['month']->month - 1] }}</span>
                @endforeach
            </div>

            <table class="sr-only">
                <caption>Omzet per bulan, 12 bulan terakhir</caption>
                <thead><tr><th scope="col">Bulan</th><th scope="col">Omzet</th></tr></thead>
                <tbody>
                    @foreach ($months as $row)
                        <tr><td>{{ $monthNames[$row['month']->month - 1] }} {{ $row['month']->year }}</td><td>{{ rupiah($row['total']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>

        {{-- Penjualan per showcase --}}
        <x-card title="Penjualan per showcase" icon="store">
            <p class="text-[14px] text-ink-2">Barang terjual · {{ \Illuminate\Support\Str::lower($selectedPeriod->label()) }}</p>
            <div class="mt-1 flex flex-wrap items-center gap-3">
                <p class="text-[36px] leading-none font-bold tracking-[-0.02em]">{{ number_format($itemsSold, 0, ',', '.') }}</p>
                @if ($itemsChange !== null)
                    <x-badge :tone="$itemsChange >= 0 ? 'success' : 'danger'" :icon="$itemsChange >= 0 ? 'trending-up' : 'trending-down'">
                        {{ $itemsChange >= 0 ? '+' : '' }}{{ number_format($itemsChange, 1, ',', '.') }}%
                        <span class="sr-only">dibanding periode sebelumnya</span>
                    </x-badge>
                @endif
            </div>
            @if ($itemsChange !== null)
                <p class="mt-1 text-caption text-ink-3">Dibanding periode sebelumnya dengan jumlah hari yang sama.</p>
            @endif

            @if ($showcaseSales->isEmpty())
                <x-empty icon="store" title="Belum ada penjualan pada periode ini" class="py-8" />
            @else
                <ul class="mt-6 space-y-4">
                    @foreach ($showcaseSales->take(5) as $row)
                        @php $share = round($row->amount / $salesTotal * 100); @endphp
                        <li class="grid grid-cols-[minmax(0,6.5rem)_1fr_3rem] items-center gap-3">
                            <span class="truncate text-[14px] text-ink-2" title="{{ $row->showcase_name }}">{{ $row->showcase_name }}</span>
                            <span class="relative flex h-6 items-center rounded-full bg-neutral-soft" role="img" aria-label="{{ $row->showcase_name }}: {{ $share }}% dari omzet, {{ rupiah($row->amount) }}">
                                <span class="bg-stripes-light h-full rounded-full bg-linear-to-r from-brand-300 to-primary" style="width: {{ max(2, $share) }}%"></span>
                            </span>
                            <span class="text-right text-[13px] font-semibold text-ink-2">{{ $share }}%</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>

    <div class="mt-6 grid gap-6 [grid-template-columns:repeat(auto-fit,minmax(min(360px,100%),1fr))]">
        <x-card title="Perlu ditindaklanjuti" icon="list-checks">
            <ul class="-my-1 divide-y divide-line">
                @foreach ($todos as [$label, $value, $url, $icon])
                    <li>
                        <a href="{{ $url }}" class="flex items-center justify-between gap-3 rounded-control py-3 text-[15px] hover:text-primary">
                            <span class="flex items-center gap-3"><x-icon :name="$icon" class="size-5 text-ink-3" /> {{ $label }}</span>
                            @if ($value > 0)<x-badge tone="warning">{{ $value }}</x-badge>@else<x-badge tone="success">0</x-badge>@endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-card>

        <x-card title="Produk terlaris" icon="tag" :subtitle="$selectedPeriod->label()">
            @forelse ($topProducts as $p)
                <div class="flex items-center justify-between gap-3 border-b border-line py-2.5 text-[15px] last:border-0">
                    <span class="min-w-0"><b class="font-semibold">{{ $p->product_name }}</b> <span class="text-ink-3">· {{ $p->showcase_name }}{{ $p->is_cold ? ' (dingin)' : '' }}</span></span>
                    <span class="shrink-0 text-right"><b>{{ $p->qty }}</b> <span class="text-caption text-ink-3">· {{ rupiah($p->amount) }}</span></span>
                </div>
            @empty
                <x-empty icon="tag" title="Belum ada penjualan pada periode ini" class="py-8" />
            @endforelse
        </x-card>

        <x-card title="Rekap kasir" icon="users-round" :subtitle="$selectedPeriod->label()">
            <x-slot:actions><x-button variant="ghost" size="sm" :href="route('cashier-recap')">Lihat semua</x-button></x-slot:actions>
            @forelse ($cashiers as $row)
                <div class="flex items-center justify-between gap-3 border-b border-line py-2.5 text-[15px] last:border-0">
                    <span class="flex min-w-0 items-center gap-2"><b class="truncate font-semibold">{{ $row->cashier->name }}</b> <x-role-chip :user="$row->cashier" /></span>
                    <span class="shrink-0 text-right"><b>{{ rupiah($row->amount) }}</b> <span class="text-caption text-ink-3">· {{ $row->trx }} trx</span></span>
                </div>
            @empty
                <x-empty icon="users-round" title="Belum ada transaksi pada periode ini" class="py-8" />
            @endforelse
        </x-card>
    </div>
</x-layouts.app>
