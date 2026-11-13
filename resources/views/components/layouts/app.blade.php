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

<div x-data="sidebar" class="flex min-h-screen">
    @include('partials.sidebar')

    <div class="flex min-w-0 flex-1 flex-col lg:py-3 lg:pr-3">
        <div @class([
            'flex flex-1 flex-col bg-page p-3 sm:p-4 lg:rounded-shell lg:p-5',
            'min-h-0 lg:h-[calc(100dvh-1.5rem)] lg:flex-none' => $bleed,
        ])>
            {{-- Topbar: satu-satunya elemen dengan backdrop-blur --}}
            <header class="sticky top-2 z-30 flex h-16 shrink-0 items-center gap-2 rounded-2xl bg-surface/85 px-3 shadow-soft backdrop-blur-md sm:gap-3 sm:px-5 lg:top-3">
                <button type="button" class="flex size-10 shrink-0 items-center justify-center rounded-full text-ink-2 hover:bg-page lg:hidden" @click="mobileOpen = true" aria-label="Buka menu" aria-controls="sidebar" :aria-expanded="mobileOpen">
                    <x-icon name="menu" class="size-5" />
                </button>
                <p class="min-w-0 flex-1 truncate text-[18px] font-bold tracking-[-0.01em] sm:text-[20px]">{{ $title }}</p>

                <form method="GET" action="{{ route('transactions.index') }}" role="search" class="relative hidden w-72 md:block xl:w-80">
                    <label for="global-search" class="sr-only">Cari no. transaksi atau no. referensi</label>
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-[18px] -translate-y-1/2 text-ink-3" />
                    <input id="global-search" name="q" type="search" autocomplete="off" placeholder="Cari no. transaksi / referensi…"
                           class="h-11 w-full rounded-full border border-transparent bg-page pr-4 pl-11 text-[15px] text-ink placeholder:text-ink-3 focus:border-primary focus:bg-surface focus:ring-4 focus:ring-primary/15 focus:outline-none">
                </form>
                <a href="{{ route('transactions.index') }}" class="flex size-10 shrink-0 items-center justify-center rounded-full border border-line bg-surface text-ink-2 hover:bg-page md:hidden" aria-label="Cari transaksi" @click="$store.navGuard.intercept($event)">
                    <x-icon name="search" class="size-5" />
                </a>

                <div class="flex shrink-0 items-center gap-1 rounded-full sm:border sm:border-line sm:bg-surface sm:p-1">
                    {{-- Bantuan: daftar pintasan keyboard --}}
                    <div x-data="{ open: false }" class="relative hidden sm:block" @keydown.escape="open = false">
                        <button type="button" class="flex size-9 items-center justify-center rounded-full text-ink-2 hover:bg-page" @click="open = !open" :aria-expanded="open" aria-haspopup="true" aria-label="Bantuan">
                            <x-icon name="circle-help" class="size-5" />
                        </button>
                        <div x-show="open" x-cloak x-transition.duration.150ms @click.outside="open = false"
                             class="absolute top-12 right-0 z-10 w-64 rounded-2xl border border-line bg-surface p-4 shadow-pop">
                            <p class="text-[14px] font-bold">Pintasan keyboard</p>
                            <dl class="mt-2 space-y-2 text-[14px] text-ink-2">
                                <div class="flex items-center justify-between gap-3"><dt>Cari menu</dt><dd><kbd class="rounded-md bg-page px-1.5 py-0.5 text-[12px] font-semibold">Ctrl/⌘ K</kbd></dd></div>
                                <div class="flex items-center justify-between gap-3"><dt>Tutup menu / dialog</dt><dd><kbd class="rounded-md bg-page px-1.5 py-0.5 text-[12px] font-semibold">Esc</kbd></dd></div>
                            </dl>
                        </div>
                    </div>

                    @if ($authUser->isDosen())
                        <a href="{{ route('approvals.index') }}" class="relative flex size-9 items-center justify-center rounded-full text-ink-2 hover:bg-page"
                           aria-label="Persetujuan{{ $pendingApprovals > 0 ? ', '.$pendingApprovals.' menunggu' : '' }}">
                            <x-icon name="bell" class="size-5" />
                            @if ($pendingApprovals > 0)
                                <span class="absolute top-1.5 right-2 size-2 rounded-full bg-danger ring-2 ring-surface" aria-hidden="true"></span>
                            @endif
                        </a>
                    @endif
                </div>

                {{-- Chip pengguna --}}
                <div x-data="{ open: false }" class="relative shrink-0" @keydown.escape="open = false">
                    <button type="button" class="flex h-11 items-center gap-2.5 rounded-full p-1 hover:bg-page sm:border sm:border-line sm:bg-surface sm:pr-3" @click="open = !open" :aria-expanded="open" aria-haspopup="true">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-linear-to-br from-brand-400 to-brand-600 text-[14px] font-bold text-white" aria-hidden="true">{{ $authUser->initials() }}</span>
                        <span class="hidden min-w-0 text-left sm:block">
                            <span class="block max-w-36 truncate text-[14px] leading-tight font-semibold">{{ $authUser->name }}</span>
                            <span class="block max-w-36 truncate text-[12px] leading-tight text-ink-3">{{ $authUser->roleLabel() }}</span>
                        </span>
                        <span class="sr-only sm:hidden">Menu akun {{ $authUser->name }}</span>
                        <x-icon name="chevron-down" class="hidden size-4 text-ink-3 sm:block" />
                    </button>
                    <div x-show="open" x-cloak x-transition.duration.150ms @click.outside="open = false"
                         class="absolute top-14 right-0 z-10 w-60 rounded-2xl border border-line bg-surface p-2 shadow-pop" role="menu">
                        <div class="px-3 pt-1 pb-2 sm:hidden">
                            <p class="truncate text-[14px] font-semibold">{{ $authUser->name }}</p>
                            <p class="truncate text-[12px] text-ink-3">{{ $authUser->roleLabel() }}</p>
                        </div>
                        <a href="{{ route('password.edit') }}" class="flex h-10 items-center gap-2 rounded-control px-3 text-[15px] font-semibold text-ink hover:bg-page" role="menuitem" @click="$store.navGuard.intercept($event)">
                            <x-icon name="key-round" class="size-[18px] text-ink-3" /> Ganti password
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex h-10 w-full items-center gap-2 rounded-control px-3 text-[15px] font-semibold text-danger hover:bg-danger-tint" role="menuitem" @click="$store.navGuard.intercept($event)">
                                <x-icon name="log-out" class="size-[18px]" /> Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main id="main" tabindex="-1" @class(['flex-1 focus:outline-none', 'pt-5 lg:pt-6' => ! $bleed, 'min-h-0 pt-3' => $bleed])>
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
