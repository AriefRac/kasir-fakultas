@props(['title' => 'Inkubasi FST', 'bleed' => false])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Inkubasi FST</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Unbounded:wght@800&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-page font-sans text-ink tabular-nums">
<div x-data="sidebar" class="flex min-h-screen">
    @include('partials.sidebar')

    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Bilah atas untuk layar kecil (PLAN D9) --}}
        <header class="on-dark flex h-14 items-center gap-3 bg-sidebar px-4 lg:hidden">
            <button type="button" class="flex size-10 items-center justify-center rounded-control border border-sidebar-line text-sidebar-text" @click="mobileOpen = true" aria-label="Buka menu">
                <x-lucide-menu class="size-5" aria-hidden="true" />
            </button>
            <span class="font-display text-[16px] font-extrabold tracking-[0.01em] text-white uppercase">Inkubasi FST</span>
        </header>

        <main id="main" @class(['flex-1', 'px-4 py-6 sm:px-6 lg:px-10 lg:pt-8 lg:pb-12' => ! $bleed])>
            @unless ($bleed)
                @include('partials.flash')
            @endunless
            {{ $slot }}
        </main>
    </div>
</div>

{{-- Modal peringatan "Keluar dari kasir?" (template jenis 4) --}}
<div x-data="{ open: false }" x-on:nav-guard-open.window="open = true" x-show="open" x-cloak
     class="fixed inset-0 z-[60] flex items-center justify-center bg-overlay p-4" role="dialog" aria-modal="true" aria-labelledby="leave-title">
    <div x-show="open" x-transition.duration.150ms x-trap.noscroll="open" @keydown.escape.window="open = false"
         class="w-full max-w-[440px] rounded-panel bg-surface p-6 shadow-xl">
        <div class="flex items-start gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-control bg-warning-soft text-warning"><x-lucide-triangle-alert class="size-5" aria-hidden="true" /></span>
            <div>
                <h2 id="leave-title" class="text-[18px] font-extrabold">Keluar dari kasir?</h2>
                <p class="mt-1 text-ink-2">Keranjang masih berisi dan belum dibayar. Isinya akan dikosongkan jika Anda keluar.</p>
            </div>
        </div>
        <div class="mt-6 flex justify-between gap-3">
            <x-button variant="secondary" type="button" @click="open = false">Tetap di kasir</x-button>
            <x-button variant="danger" type="button" @click="open = false; $store.navGuard.proceed()">Kosongkan dan keluar</x-button>
        </div>
    </div>
</div>
@stack('scripts')
</body>
</html>
