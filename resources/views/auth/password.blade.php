@if ($forced)
<x-layouts.guest title="Ganti password">
    <div class="rounded-login border border-line bg-surface p-8 sm:p-10">
        <div class="font-display text-[28px] font-extrabold tracking-[0.01em] text-sidebar uppercase">Inkubasi FST</div>
        <h1 class="mt-8 text-[24px] font-extrabold tracking-[-0.01em]">Ganti password dulu</h1>
        <p class="mt-1 text-ink-2">Password Anda baru direset oleh Admin. Buat password baru sebelum melanjutkan.</p>
        @include('auth.partials.password-form')
        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <x-button variant="text" class="w-full">Keluar</x-button>
        </form>
    </div>
</x-layouts.guest>
@else
<x-layouts.app title="Ganti password">
    <x-page-header title="Ganti password" />
    <x-card class="max-w-xl">
        @include('auth.partials.password-form')
    </x-card>
</x-layouts.app>
@endif
