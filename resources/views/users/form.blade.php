@php $editing = $user->exists; @endphp
<x-layouts.app :title="$editing ? 'Ubah akun' : 'Tambah akun'">
    <x-page-header :title="$editing ? 'Ubah akun' : 'Tambah akun'" :back="route('users.index')" />

    <form method="POST" action="{{ $editing ? route('users.update', $user) : route('users.store') }}"
          x-data="{ type: @js(old('account_type', $user->account_type->value)), role: @js(old('role', $user->role?->value)) }"
          class="flex flex-wrap gap-6">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-card title="Data akun" class="flex-[999_1_560px]">
            <div class="grid gap-5 sm:grid-cols-2">
                @unless ($editing)
                    <fieldset class="sm:col-span-2">
                        <legend class="form-label">Jenis akun</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="choice-card"><input type="radio" name="account_type" value="operational" x-model="type" class="size-5 accent-primary"> <span><span class="block font-bold">Operasional</span><span class="text-caption text-ink-3">Admin, Dosen, atau Kasir</span></span></label>
                            <label class="choice-card"><input type="radio" name="account_type" value="portal" x-model="type" class="size-5 accent-primary"> <span><span class="block font-bold">Portal</span><span class="text-caption text-ink-3">Supplier (belum aktif di MVP)</span></span></label>
                        </div>
                    </fieldset>
                    <fieldset class="sm:col-span-2" x-show="type === 'operational'">
                        <legend class="form-label">Peran</legend>
                        <div class="grid gap-3 sm:grid-cols-3">
                            @foreach (\App\Enums\Role::cases() as $role)
                                <label class="choice-card"><input type="radio" name="role" value="{{ $role->value }}" x-model="role" class="size-5 accent-primary"> <span class="font-bold">{{ $role->label() }}</span></label>
                            @endforeach
                        </div>
                        @error('role')<p class="form-error">{{ $message }}</p>@enderror
                    </fieldset>
                @else
                    <div class="sm:col-span-2 flex items-center gap-2"><span class="form-label mb-0">Peran:</span> <x-role-chip :user="$user" /></div>
                @endunless

                <x-input name="name" label="Nama lengkap" :value="$user->name" required class="sm:col-span-2" />
                <x-input name="username" label="Username" :value="$user->username" required autocomplete="off" />
                <x-input name="email" type="email" label="Email (opsional)" :value="$user->email" />
                <div x-show="role === 'kasir' || role === 'dosen'" class="sm:col-span-1">
                    <x-input name="identity_number" label="NIM / NIDN / NIP" :value="$user->identity_number" hint="Kasir: NIM. Dosen: NIDN atau NIP. Dipakai untuk mengenali akun yang juga supplier." />
                </div>
                <div x-show="role === 'kasir'">
                    <x-input name="active_until" type="date" label="Masa aktif sampai" :value="$user->active_until?->toDateString()" hint="Akun nonaktif otomatis setelah tanggal ini." />
                </div>
                @unless ($editing)
                    <x-input name="password" type="password" label="Password awal" hint="Minimal 8 karakter. Wajib diganti saat pertama masuk." autocomplete="new-password" required />
                @endunless
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <x-button variant="secondary" :href="route('users.index')">Batal</x-button>
                <x-button size="lg">{{ $editing ? 'Simpan perubahan' : 'Buat akun' }}</x-button>
            </div>
        </x-card>

        <div class="flex w-full flex-col gap-4">
            <x-alert tone="lock" title="Pemisahan tugas">
                Admin tidak bisa menyetujui pencairan, refund, atau perubahan markup. Akun Dosen baru aktif setelah disetujui Dosen Pengawas yang aktif, lalu Dosen lama otomatis nonaktif.
            </x-alert>
            <div x-show="role === 'dosen' && type === 'operational'">
                <x-alert tone="warning">Role Admin dan Dosen tidak boleh dipegang orang yang sama.</x-alert>
            </div>
        </div>
    </form>
</x-layouts.app>
