@php
    $tabs = [
        ['Stok per showcase', 'stock.index'],
        ['Riwayat mutasi', 'stock.movements'],
        ['Opname', 'stock.opnames.index'],
    ];
@endphp
<nav aria-label="Bagian stok" class="mb-6 flex flex-wrap gap-2">
    @foreach ($tabs as [$label, $route])
        @php $active = request()->routeIs($route) || ($route === 'stock.opnames.index' && request()->routeIs('stock.opnames.*')); @endphp
        <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
           @class(['inline-flex h-11 items-center rounded-full px-5 text-[15px] font-bold', 'bg-primary text-white' => $active, 'border border-line-chip bg-surface text-ink' => ! $active])>{{ $label }}</a>
    @endforeach
</nav>
