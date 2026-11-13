@php $editing = $showcase->exists; @endphp
<x-layouts.app :title="$editing ? 'Ubah showcase' : 'Tambah showcase'">
    <x-page-header :title="$editing ? 'Ubah showcase' : 'Tambah showcase'" :back="route('showcases.index')" />

    <form method="POST" action="{{ $editing ? route('showcases.update', $showcase) : route('showcases.store') }}" class="flex flex-wrap gap-6"
          x-data="{ type: @js(old('type', $showcase->type->value)) }">
        @csrf
        @if ($editing) @method('PUT') @endif
        <x-card title="Data showcase" class="flex-[999_1_560px]">
            <div class="grid gap-5 sm:grid-cols-2">
                @unless ($editing)
                    <fieldset class="sm:col-span-2">
                        <legend class="form-label">Jenis</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="choice-card"><input type="radio" name="type" value="general_shelf" x-model="type" class="size-5 accent-primary"> <x-lucide-shelving-unit class="size-5 text-ink-3" aria-hidden="true" /> <span class="font-bold">Rak Umum</span></label>
                            <label class="choice-card"><input type="radio" name="type" value="fridge" x-model="type" class="size-5 accent-primary"> <x-lucide-snowflake class="size-5 text-cold" aria-hidden="true" /> <span class="font-bold">Kulkas</span></label>
                        </div>
                        <p class="form-hint">Lemari milik pihak lain (showcase berbayar) ditunda sampai perjanjian disepakati.</p>
                    </fieldset>
                @endunless
                <x-input name="code" label="Kode" :value="$showcase->code" required placeholder="KULKAS-2" />
                <x-input name="name" label="Nama" :value="$showcase->name" required placeholder="Kulkas 2" />
                <x-input name="location" label="Lokasi fisik" :value="$showcase->location" placeholder="Gedung FST lt. 1" />
                <x-input name="capacity" type="number" label="Kapasitas (opsional)" :value="$showcase->capacity" min="1" />
                <x-input name="cold_fee" label="Biaya showcase per unit" :value="$showcase->cold_fee" money hint="Default kulkas baru {{ rupiah($defaultColdFee) }}; Rak Umum Rp0. Berlaku untuk penjualan berikutnya." />
                @if ($editing)
                    <x-select name="status" label="Status" :options="\App\Enums\RecordStatus::options()" :value="$showcase->status" hint="Tidak bisa dinonaktifkan selama masih ada stok atau penempatan aktif." />
                @endif
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <x-button variant="secondary" :href="route('showcases.index')">Batal</x-button>
                <x-button size="lg">{{ $editing ? 'Simpan perubahan' : 'Simpan showcase' }}</x-button>
            </div>
        </x-card>
        <div class="flex w-full flex-col gap-4">
            <x-alert tone="info">Semua showcase di MVP milik pengelola. Biaya showcase masuk dana usaha bersama markup.</x-alert>
        </div>
    </form>
</x-layouts.app>
