<x-layouts.guest title="Masuk">
    <div class="rounded-login bg-surface p-6 shadow-soft sm:p-10">
        <h1 class="text-[24px] font-bold tracking-[-0.02em]">Masuk ke akun Anda</h1>
        <p class="mt-1 text-[15px] text-ink-2">Kasir titip jual Fakultas Sains dan Teknologi</p>

        @if (session('status'))
            <x-alert tone="success" class="mt-5">{{ session('status') }}</x-alert>
        @endif
        @if ($errors->has('login'))
            <x-alert tone="danger" class="mt-5" role="alert">{{ $errors->first('login') }}</x-alert>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5" x-data="{ show: false }">
            @csrf
            <div>
                <x-label for="login">Username atau email</x-label>
                <input id="login" name="login" type="text" value="{{ old('login') }}" class="form-control" autocomplete="username" autofocus required
                       @error('login') aria-invalid="true" @enderror>
            </div>
            <div>
                <x-label for="password">Password</x-label>
                <div class="relative">
                    <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" class="form-control pr-12" autocomplete="current-password" required>
                    <button type="button" class="absolute inset-y-0 right-1 my-auto flex size-10 items-center justify-center rounded-control text-ink-2 hover:bg-page" @click="show = !show" :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                        <x-icon name="eye" class="size-5" x-show="!show" />
                        <x-icon name="eye-off" class="size-5" x-show="show" x-cloak />
                    </button>
                </div>
            </div>
            <label class="flex items-center gap-2 text-[15px] text-ink-2">
                <input type="checkbox" name="remember" value="1" class="size-5 rounded accent-primary"> Ingat saya di perangkat ini
            </label>
            <x-button size="lg" class="w-full">Masuk</x-button>
        </form>

        <p class="mt-6 rounded-control bg-page px-4 py-3 text-caption text-ink-3">Setiap kasir wajib masuk dengan akunnya sendiri. Lupa password? Minta Admin untuk mereset.</p>
    </div>
</x-layouts.guest>
