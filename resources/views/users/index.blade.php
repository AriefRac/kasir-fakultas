<x-layouts.app title="Pengguna">
    <x-page-header title="Pengguna" subtitle="Akun operasional satu peran. Kasir wajib NIM dan masa aktif.">
        <x-slot:actions>
            <x-button :href="route('users.create')" icon="user-plus">Tambah akun</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <x-input name="q" type="search" label="Cari pengguna" :value="request('q')" placeholder="Nama atau username, mis. admin" class="w-full sm:w-64" />
        <x-select name="role" label="Peran" :options="['admin' => 'Admin', 'dosen' => 'Dosen', 'kasir' => 'Kasir', 'portal' => 'Akun portal']" :value="request('role')" placeholder="Semua" class="w-40" />
        <x-select name="status" label="Status" :options="\App\Enums\UserStatus::options()" :value="request('status')" placeholder="Semua" class="w-56" />
        <x-button variant="secondary" icon="search">Terapkan</x-button>
    </form>

    <x-table caption="Daftar pengguna">
        <thead>
            <tr>
                <th scope="col" class="th">Nama</th>
                <th scope="col" class="th">Peran</th>
                <th scope="col" class="th">No. identitas</th>
                <th scope="col" class="th">Masa aktif</th>
                <th scope="col" class="th">Status</th>
                <th scope="col" class="th">Terakhir masuk</th>
                <th scope="col" class="th"><span class="sr-only">Aksi</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $user)
                <tr>
                    <td class="td">
                        <div class="font-bold">{{ $user->name }}</div>
                        <div class="text-caption text-ink-3">{{ $user->username }}{{ $user->email ? ' · '.$user->email : '' }}</div>
                    </td>
                    <td class="td"><x-role-chip :user="$user" /></td>
                    <td class="td">{{ mask_account($user->identity_number) }}</td>
                    <td class="td">{{ $user->active_until ? wib_date($user->active_until) : '-' }}</td>
                    <td class="td">
                        <x-status :value="$user->status" />
                        @if ($user->must_change_password)<div class="mt-1 text-caption text-ink-3">Wajib ganti password</div>@endif
                    </td>
                    <td class="td text-caption text-ink-3">{{ $user->last_login_at ? wib_datetime($user->last_login_at) : 'Belum pernah' }}</td>
                    <td class="td">
                        <div class="flex justify-end gap-1">
                            <x-button variant="text" size="sm" :href="route('users.edit', $user)">Ubah</x-button>
                            <x-confirm :action="route('users.reset-password', $user)" title="Reset password {{ $user->username }}?" trigger="Reset password" trigger-variant="text" confirm="Reset password">
                                Sistem membuat password sementara. Pengguna wajib menggantinya saat masuk. Tercatat di audit log.
                            </x-confirm>
                            @if ($user->id !== auth()->id() && $user->status !== \App\Enums\UserStatus::PendingApproval && ! ($user->isDosen() && $user->status === \App\Enums\UserStatus::Active))
                                @if ($user->status === \App\Enums\UserStatus::Active)
                                    <x-confirm :action="route('users.toggle-status', $user)" title="Nonaktifkan {{ $user->name }}?" variant="danger" trigger="Nonaktifkan" trigger-variant="text" confirm="Nonaktifkan">
                                        Akun tidak bisa dipakai masuk sampai diaktifkan lagi.
                                    </x-confirm>
                                @elseif (! $user->isDosen())
                                    <form method="POST" action="{{ route('users.toggle-status', $user) }}">@csrf<x-button variant="text" size="sm">Aktifkan</x-button></form>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="user-cog" title="Tidak ada akun yang cocok" /></td></tr>
            @endforelse
        </tbody>
    </x-table>
    {{ $users->links() }}
</x-layouts.app>
