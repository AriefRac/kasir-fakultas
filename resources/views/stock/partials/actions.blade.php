@can('record-stock')
    <x-button variant="secondary" size="sm" :href="route('stock.receipts.create')" icon="package-plus">Barang masuk</x-button>
    <x-button variant="secondary" size="sm" :href="route('stock.transfers.create')" icon="arrow-left-right">Pindah stok</x-button>
    <x-button variant="secondary" size="sm" :href="route('stock.outgoing.create')" icon="archive">Retur / rusak</x-button>
    <x-button variant="secondary" size="sm" :href="route('stock.opnames.create')" icon="clipboard-check">Opname</x-button>
@endcan
