@php $price = $placement->pricing($commissionBp); @endphp
<x-layouts.app title="Ubah penempatan">
    <x-page-header title="Ubah penempatan" :subtitle="$placement->label()" :back="route('products.show', $placement->product_id)" />

    <form method="POST" action="{{ route('placements.update', $placement) }}" class="flex flex-wrap gap-6"
          x-data="{ follow: @js(old('follow_showcase', $placement->cold_fee_override === null)) }">
        @csrf
        @method('PUT')
        <x-card title="Biaya showcase" subtitle="Tambahan harga per unit untuk barang di showcase ini; masuk dana usaha pengelola." class="flex-[999_1_560px]">
            <label class="choice-card mb-4">
                <input type="checkbox" name="follow_showcase" value="1" x-model="follow" class="size-5 accent-primary">
                <span><span class="block font-bold">Ikut showcase ({{ rupiah($placement->showcase->cold_fee) }})</span><span class="text-caption text-ink-3">Jika biaya showcase {{ $placement->showcase->name }} diubah, penempatan ini ikut berubah untuk penjualan berikutnya.</span></span>
            </label>
            <div x-show="!follow">
                <x-input name="cold_fee_override" label="Biaya showcase khusus penempatan ini" :value="$placement->cold_fee_override ?? $placement->showcase->cold_fee" money />
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <x-button variant="secondary" :href="route('products.show', $placement->product_id)">Batal</x-button>
                <x-button size="lg">Simpan</x-button>
            </div>
        </x-card>

        <x-card title="Rincian harga jual saat ini" class="w-full">
            <dl class="space-y-2 text-[15px]">
                <div class="flex justify-between"><dt class="text-ink-2">Harga jual dasar</dt><dd class="font-bold">{{ rupiah($price['base_selling_price']) }}</dd></div>
                <div class="flex justify-between"><dt class="text-ink-2">Komisi {{ \App\Support\Money::bpToPercent($price['commission_bp']) }}</dt><dd class="font-bold">{{ rupiah($price['commission_unit']) }}</dd></div>
                <div class="flex justify-between"><dt class="text-ink-2">Hak supplier</dt><dd class="font-bold">{{ rupiah($price['supplier_net_unit']) }}</dd></div>
                <div class="flex justify-between"><dt class="text-ink-2">Biaya showcase</dt><dd class="font-bold">{{ rupiah($price['cold_fee']) }}</dd></div>
                <div class="flex justify-between border-t border-line pt-2"><dt class="font-bold">Harga jual akhir</dt><dd class="text-[18px] font-bold">{{ rupiah($price['final_selling_price']) }}</dd></div>
            </dl>
            <p class="mt-3 text-caption text-ink-3">Tarif lemari pihak lain dan mode tagih disiapkan untuk tahap showcase berbayar dan kosong di MVP.</p>
        </x-card>
    </form>
</x-layouts.app>
