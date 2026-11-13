@php
    $tabs = [
        ['Stok per showcase', 'stock.index'],
        ['Riwayat mutasi', 'stock.movements'],
        ['Opname', 'stock.opnames.index'],
    ];
@endphp
<nav aria-label="Bagian stok" class="pill-group mb-6">
    @foreach ($tabs as [$label, $route])
        @php $active = request()->routeIs($route) || ($route === 'stock.opnames.index' && request()->routeIs('stock.opnames.*')); @endphp
        <x-filter-pill :href="route($route)" :active="$active" current="page">{{ $label }}</x-filter-pill>
    @endforeach
</nav>
