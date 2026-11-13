@if ($forced)
<x-layouts.guest title="Ganti password">
    <div class="rounded-login bg-surface p-6 shadow-soft sm:p-10">
        <h1 class="text-[24px] font-bold tracking-[-0.02em]">Ganti password dulu</h1>
        <p class="mt-1 text-[15px] text-ink-2">Password Anda baru direset oleh Admin. Buat password baru sebelum melanjutkan.</p>
        @include('auth.partials.password-form')
        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <x-button variant="ghost" class="w-full">Keluar</x-button>
        </form>
    </div>
</x-layouts.guest>
@else
<x-layouts.app title="Ganti password">
    <x-page-header title="Ganti password" />
    <x-card class="max-w-xl" title="Password baru" subtitle="Gunakan minimal 8 karakter yang sulit ditebak." icon="key-round">
        @include('auth.partials.password-form')
    </x-card>
</x-layouts.app>
@endif
