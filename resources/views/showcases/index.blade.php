<x-layouts.app title="Showcase">
    <x-page-header title="Showcase" subtitle="Tempat barang disimpan. Biaya showcase ditambahkan ke harga jual barang di showcase itu.">
        <x-slot:actions>
            @can('manage-showcases')
                <x-button :href="route('showcases.create')" icon="plus">Tambah showcase</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 [grid-template-columns:repeat(auto-fit,minmax(min(300px,100%),1fr))]">
        @foreach ($showcases as $showcase)
            <section class="rounded-card border border-line bg-surface p-5" aria-labelledby="sc-{{ $showcase->id }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span @class(['flex size-12 items-center justify-center rounded-[12px]', 'bg-cold-soft text-cold' => $showcase->isCold(), 'bg-primary-soft text-primary' => ! $showcase->isCold()])>
                            <x-dynamic-component :component="'lucide-'.$showcase->icon()" class="size-6" aria-hidden="true" />
                        </span>
                        <div>
                            <h2 id="sc-{{ $showcase->id }}" class="text-[18px] font-extrabold">{{ $showcase->name }}</h2>
                            <p class="text-caption text-ink-3">{{ $showcase->code }} · {{ $showcase->type->label() }} · {{ $showcase->owner->name }}</p>
                        </div>
                    </div>
                    <x-status :value="$showcase->status" />
                </div>
                <dl class="mt-4 grid grid-cols-3 gap-3 text-[15px]">
                    <div><dt class="text-caption text-ink-3">Biaya showcase</dt><dd class="font-bold">{{ $showcase->cold_fee ? rupiah($showcase->cold_fee) : 'Rp0' }}</dd></div>
                    <div><dt class="text-caption text-ink-3">Penempatan</dt><dd class="font-bold">{{ $showcase->active_placements_count }}</dd></div>
                    <div><dt class="text-caption text-ink-3">Stok</dt><dd class="font-bold">{{ (int) $showcase->total_stock }}</dd></div>
                </dl>
                <p class="mt-3 text-caption text-ink-3">{{ $showcase->location ?: 'Lokasi belum diisi' }}{{ $showcase->capacity ? ' · kapasitas '.$showcase->capacity : '' }}</p>
                @can('manage-showcases')
                    <div class="mt-4 flex gap-2">
                        <x-button variant="secondary" size="sm" :href="route('showcases.edit', $showcase)" icon="pencil">Ubah</x-button>
                        <x-button variant="text" size="sm" :href="route('stock.index', ['showcase' => $showcase->id])">Lihat stok</x-button>
                    </div>
                @endcan
            </section>
        @endforeach
    </div>
</x-layouts.app>
