@php
    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $pending = $requests->firstWhere('status', \App\Enums\RequestStatus::Requested);
@endphp
<x-layouts.app title="Pengaturan">
    <x-page-header title="Pengaturan" subtitle="{{ $canEdit ? 'Perubahan tercatat di audit log. Komisi baru berlaku setelah disetujui Dosen Pengawas.' : 'Lihat saja. Anda menyetujui perubahan komisi di kotak persetujuan.' }}" />

    <div class="flex flex-wrap gap-6">
        <div class="flex flex-[999_1_560px] flex-col gap-6">
            <x-card title="Komisi" subtitle="Persentase dari harga jual dasar, dipotong dari hak supplier; pendapatan pengelola (FR-SET-01).">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-caption text-ink-3">Berlaku sekarang</p>
                        <p class="text-kpi font-bold">{{ \App\Support\Money::bpToPercent((int) $s['commission_bp']) }}</p>
                    </div>
                    @if ($pending)
                        <x-chip tone="warning">Diajukan {{ \App\Support\Money::bpToPercent((int) $pending->new_value) }}, menunggu Dosen</x-chip>
                    @endif
                </div>
                @if ($canEdit && ! $pending)
                    <form method="POST" action="{{ route('settings.commission') }}" class="mt-5 grid gap-4 sm:grid-cols-[180px_1fr_auto] sm:items-end">
                        @csrf
                        <x-input name="commission_percent" type="number" step="0.01" min="0" max="100" label="Komisi baru (%)" required />
                        <x-input name="reason" label="Alasan" required placeholder="Contoh: kenaikan biaya operasional" />
                        <x-button variant="soft" icon="send">Ajukan ke Dosen</x-button>
                    </form>
                @endif
                @if ($requests->isNotEmpty())
                    <div class="mt-5 border-t border-line pt-4">
                        <p class="mb-2 text-caption font-bold text-ink-2">Riwayat pengajuan</p>
                        <ul class="space-y-2 text-[15px]">
                            @foreach ($requests as $req)
                                <li class="flex flex-wrap items-center justify-between gap-2">
                                    <span>{{ \App\Support\Money::bpToPercent((int) $req->old_value) }} → <b>{{ \App\Support\Money::bpToPercent((int) $req->new_value) }}</b> <span class="text-caption text-ink-3">oleh {{ $req->requester->name }}, {{ wib_datetime($req->created_at) }}{{ $req->effective_at ? ' · berlaku '.wib_datetime($req->effective_at) : '' }}</span></span>
                                    <x-status :value="$req->status" />
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </x-card>

            <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="flex flex-col gap-6">
                @csrf
                @method('PUT')
                <fieldset @disabled(! $canEdit) class="flex flex-col gap-6">
                    <x-card title="Harga & stok">
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-input name="default_cold_fee" label="Biaya showcase default kulkas baru" :value="$s['default_cold_fee']" money />
                            <x-input name="mdr_percent" type="number" step="0.01" min="0" max="10" label="MDR QRIS (%)" :value="((int) $s['mdr_bp']) / 100" hint="Ditanggung pengelola dari komisi. Default 0%." />
                            <label class="choice-card sm:col-span-2">
                                <input type="checkbox" name="allow_negative_stock" value="1" @checked($s['allow_negative_stock']) class="size-5 accent-primary">
                                <span><span class="block font-bold">Izinkan stok minus</span><span class="text-caption text-ink-3">Jika aktif, kasir tetap bisa menekan Bayar walau qty melebihi stok tercatat (FR-STK-05).</span></span>
                            </label>
                        </div>
                    </x-card>

                    <x-card title="QRIS statis" subtitle="QRIS dicetak di meja kasir; gambar tidak diunggah (FR-SET-03).">
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-input name="merchant_nmid" label="NMID" :value="$s['merchant_nmid']" />
                            <x-input name="merchant_name" label="Nama merchant" :value="$s['merchant_name']" />
                            <x-input name="reference_digits" type="number" min="4" max="20" label="Jumlah digit no. referensi" :value="$s['reference_digits']" hint="Default 6 digit terakhir ID pembayaran." />
                            <x-input name="reference_unique_days" type="number" min="1" label="No. referensi unik selama (hari)" :value="$s['reference_unique_days']" hint="Nomor yang sama dalam rentang ini ditolak, kecuali diizinkan Admin." />
                        </div>
                    </x-card>

                    <x-card title="Pencairan" subtitle="Periode default Jumat 00.00 sampai Kamis 23.59.59 WIB (FR-PCR-01).">
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-select name="payout_cutoff_day" label="Hari cutoff" :options="$days" :value="$s['payout_cutoff_day']" />
                            <x-input name="payout_cutoff_time" type="time" label="Jam cutoff" :value="$s['payout_cutoff_time']" hint="Draf dibuat otomatis 5 menit setelah cutoff." />
                        </div>
                    </x-card>

                    <x-card title="Kop laporan & CSV">
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-input name="report_unit_name" label="Nama unit" :value="$s['report_unit_name']" class="sm:col-span-2" />
                            <x-textarea name="report_address" label="Alamat" :value="$s['report_address']" rows="2" class="sm:col-span-2" />
                            <x-input name="report_signer_name" label="Nama penandatangan (Dosen Pengawas)" :value="$s['report_signer_name']" />
                            <div>
                                <x-label for="logo">Logo (opsional)</x-label>
                                <input id="logo" type="file" name="logo" accept="image/*" class="form-control pt-2.5">
                                @if ($s['report_logo_path'])<p class="form-hint">Logo sudah diunggah.</p>@endif
                            </div>
                            <fieldset class="sm:col-span-2">
                                <legend class="form-label">Pemisah CSV</legend>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <label class="choice-card"><input type="radio" name="csv_separator" value=";" @checked($s['csv_separator'] === ';') class="size-5 accent-primary"> <span><span class="block font-bold">Titik koma (;)</span><span class="text-caption text-ink-3">Cocok untuk Excel berlokal Indonesia</span></span></label>
                                    <label class="choice-card"><input type="radio" name="csv_separator" value="," @checked($s['csv_separator'] === ',') class="size-5 accent-primary"> <span><span class="block font-bold">Koma (,)</span><span class="text-caption text-ink-3">Standar internasional</span></span></label>
                                </div>
                            </fieldset>
                        </div>
                    </x-card>
                </fieldset>
                @if ($canEdit)
                    <div class="flex justify-end"><x-button size="lg">Simpan pengaturan</x-button></div>
                @endif
            </form>
        </div>
    </div>
</x-layouts.app>
