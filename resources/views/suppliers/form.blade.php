@php $editing = $supplier->exists; @endphp
<x-layouts.app :title="$editing ? 'Ubah supplier' : 'Tambah supplier'">
    <x-page-header :title="$editing ? 'Ubah supplier' : 'Tambah supplier'" :back="$editing ? route('suppliers.show', $supplier) : route('suppliers.index')" />

    <form method="POST" action="{{ $editing ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="flex flex-wrap gap-6"
          x-data="{ type: @js(old('type', $supplier->type->value)) }">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="flex flex-[999_1_560px] flex-col gap-6">
            <x-card title="Identitas">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input name="name" label="Nama supplier" :value="$supplier->name" required class="sm:col-span-2" />
                    <fieldset class="sm:col-span-2">
                        <legend class="form-label">Jenis</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="choice-card"><input type="radio" name="type" value="civitas" x-model="type" class="size-5 accent-primary"> <span><span class="block font-bold">Civitas</span><span class="text-caption text-ink-3">Mahasiswa, dosen, tendik</span></span></label>
                            <label class="choice-card"><input type="radio" name="type" value="external" x-model="type" class="size-5 accent-primary"> <span><span class="block font-bold">Eksternal</span><span class="text-caption text-ink-3">UMKM atau pihak luar kampus</span></span></label>
                        </div>
                    </fieldset>
                    <div x-show="type === 'civitas'" class="sm:col-span-2">
                        <x-input name="identity_number" label="NIM / NIDN / NIP" :value="$supplier->identity_number" hint="Wajib untuk civitas. Dipakai untuk menandai transaksi kasir atas barang miliknya sendiri (LAP-08)." />
                    </div>
                    <x-input name="phone" label="No. HP / WhatsApp" :value="$supplier->phone" inputmode="tel" />
                    <x-input name="email" type="email" label="Email (opsional)" :value="$supplier->email" />
                    @if ($editing)
                        <x-select name="status" label="Status" :options="\App\Enums\RecordStatus::options()" :value="$supplier->status" />
                    @endif
                </div>
            </x-card>

            <x-card title="Rekening pencairan" subtitle="Bank atau e-wallet. Perubahan rekening ditandai di LAP-03.">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input name="bank_name" label="Bank / e-wallet" :value="$supplier->bankAccount?->bank_name" placeholder="BSI, BRI, DANA, ..." />
                    <x-input name="account_number" label="Nomor rekening" :value="$supplier->bankAccount?->account_number" inputmode="numeric" />
                    <x-input name="account_holder" label="Atas nama" :value="$supplier->bankAccount?->account_holder" class="sm:col-span-2" />
                </div>
            </x-card>

            <div class="flex justify-end gap-3">
                <x-button variant="secondary" :href="$editing ? route('suppliers.show', $supplier) : route('suppliers.index')">Batal</x-button>
                <x-button size="lg">{{ $editing ? 'Simpan perubahan' : 'Simpan supplier' }}</x-button>
            </div>
        </div>

        <div class="flex w-full flex-col gap-4">
            @if (auth()->user()->isDosen())
                <x-alert tone="info" title="Didaftarkan oleh Dosen">Data langsung aktif dan tercatat di audit log. Mengubah data yang sudah ada tetap tugas Admin.</x-alert>
            @endif
            <x-alert tone="lock">Nomor rekening hanya tampil lengkap di halaman detail; di daftar disamarkan.</x-alert>
        </div>
    </form>
</x-layouts.app>
