<x-layouts.guest title="Masuk">
    <div class="rounded-login border border-line bg-surface p-8 sm:p-10">
        <div class="font-display text-[28px] font-extrabold tracking-[0.01em] text-sidebar uppercase">Inkubasi FST</div>
        <p class="mt-1 text-ink-2">Kasir titip jual Fakultas Sains dan Teknologi</p>

        <h1 class="mt-8 text-[24px] font-extrabold tracking-[-0.01em]">Masuk ke akun Anda</h1>

        @if (session('status'))
            <x-alert tone="success" class="mt-4">{{ session('status') }}</x-alert>
        @endif
        @if ($errors->has('login'))
            <x-alert tone="danger" class="mt-4" role="alert">{{ $errors->first('login') }}</x-alert>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5" x-data="{ show: false }">
            @csrf
            <div>
                <label for="login" class="form-label">Username atau email</label>
                <input id="login" name="login" type="text" value="{{ old('login') }}" class="form-control" autocomplete="username" autofocus required
                       @error('login') aria-invalid="true" @enderror>
            </div>
            <div>
                <label for="password" class="form-label">Password</label>
                <div class="relative">
                    <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" class="form-control pr-12" autocomplete="current-password" required>
                    <button type="button" class="absolute inset-y-0 right-1 my-auto flex size-10 items-center justify-center rounded-control text-ink-2" @click="show = !show" :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                        <x-lucide-eye class="size-5" aria-hidden="true" x-show="!show" />
                        <x-lucide-eye-off class="size-5" aria-hidden="true" x-show="show" x-cloak />
                    </button>
                </div>
            </div>
            <label class="flex items-center gap-2 text-[15px] text-ink-2">
                <input type="checkbox" name="remember" value="1" class="size-5 accent-primary"> Ingat saya di perangkat ini
            </label>
            <x-button size="lg" class="w-full">Masuk</x-button>
        </form>

        <p class="mt-6 text-caption text-ink-3">Setiap kasir wajib masuk dengan akunnya sendiri. Lupa password? Minta Admin untuk mereset.</p>
    </div>
</x-layouts.guest>
