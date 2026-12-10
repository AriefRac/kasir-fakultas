@props(['title' => 'Inkubasi FST', 'bleed' => false])
@php
    $authUser = auth()->user();
    $pendingApprovals = $authUser->isDosen() ? app(\App\Services\ApprovalInbox::class)->count() : 0;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Inkubasi FST</title>
    <link rel="preload" href="/fonts/plus-jakarta-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface font-sans text-ink tabular-nums">
<a href="#main" class="sr-only z-[80] rounded-control bg-primary px-4 py-2 font-semibold text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Lewati ke konten</a>

<div x-data="sidebar" @class(['flex min-h-screen', 'md:h-dvh md:overflow-hidden' => $bleed])>
    @include('partials.sidebar')
    @include('partials.bottom-nav')

    <div class="flex min-w-0 flex-1 flex-col lg:py-3 lg:pr-3">
        <div @class([
            'flex flex-1 flex-col bg-page p-3 sm:p-4 lg:rounded-shell lg:p-5',
            'min-h-0 md:h-dvh md:flex-none lg:h-[calc(100dvh-1.5rem)]' => $bleed,
        ])>
            <main id="main" tabindex="-1" @class(['flex-1 focus:outline-none max-md:pb-[calc(4.5rem+env(safe-area-inset-bottom))]', 'min-h-0' => $bleed])>
                @unless ($bleed)
                    @include('partials.flash')
                @endunless
                {{ $slot }}
            </main>
        </div>
    </div>
</div>

{{-- Modal peringatan "Keluar dari kasir?" --}}
<div x-data="{ open: false }" x-on:nav-guard-open.window="open = true">
    <x-modal title="Keluar dari kasir?" tone="warning" show="open">
        Keranjang masih berisi dan belum dibayar. Isinya akan dikosongkan jika Anda keluar.
        <x-slot:footer>
            <x-button variant="secondary" type="button" @click="open = false">Tetap di kasir</x-button>
            <x-button variant="danger-solid" type="button" @click="open = false; $store.navGuard.proceed()">Kosongkan dan keluar</x-button>
        </x-slot:footer>
    </x-modal>
</div>
@stack('scripts')
</body>
</html>
