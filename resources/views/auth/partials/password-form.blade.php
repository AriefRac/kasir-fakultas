<form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5">
    @csrf
    @method('PUT')
    <x-input name="current_password" type="password" label="Password saat ini" autocomplete="current-password" required />
    <x-input name="password" type="password" label="Password baru" hint="Minimal 8 karakter." autocomplete="new-password" required />
    <x-input name="password_confirmation" type="password" label="Ulangi password baru" autocomplete="new-password" required />
    <x-button size="lg" class="w-full">Simpan password</x-button>
</form>
