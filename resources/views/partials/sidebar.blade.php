@php
    $user = auth()->user();
    $pendingApprovals = $user->isDosen() ? app(\App\Services\ApprovalInbox::class)->count() : 0;
    $groups = match (true) {
        $user->isAdmin() => [
            null => [
                ['Dashboard', 'dashboard', 'layout-dashboard', 'dashboard'],
            ],
            'Operasional' => [
                ['Kasir', 'pos.index', 'shopping-cart', 'pos.*'],
                ['Transaksi', 'transactions.index', 'receipt-text', 'transactions.*'],
                ['Rekap kasir', 'cashier-recap', 'users-round', 'cashier-recap'],
                ['Stok', 'stock.index', 'package', 'stock.*'],
                ['Rekonsiliasi QRIS', 'recon.index', 'qr-code', 'recon.*'],
            ],
            'Keuangan' => [
                ['Pencairan Jumat', 'payouts.index', 'calendar-days', 'payouts.*'],
                ['Refund', 'refunds.index', 'undo-2', 'refunds.*'],
                ['Kelebihan bayar', 'overpayments.index', 'wallet', 'overpayments.*'],
            ],
            'Master data' => [
                ['Produk & penempatan', 'products.index', 'tag', 'products.*|placements.*'],
                ['Supplier', 'suppliers.index', 'store', 'suppliers.*'],
                ['Showcase', 'showcases.index', 'map-pin', 'showcases.*'],
            ],
            'Sistem' => [
                ['Pengguna', 'users.index', 'user-cog', 'users.*'],
                ['Laporan', 'reports.index', 'chart-column', 'reports.*'],
                ['Audit log', 'audit.index', 'history', 'audit.*'],
                ['Pengaturan', 'settings.edit', 'sliders-horizontal', 'settings.*'],
            ],
        ],
        $user->isDosen() => [
            null => [
                ['Persetujuan', 'approvals.index', 'inbox', 'approvals.*', $pendingApprovals],
                ['Dashboard', 'dashboard', 'layout-dashboard', 'dashboard'],
            ],
            'Pengawasan' => [
                ['Rekap kasir', 'cashier-recap', 'users-round', 'cashier-recap'],
                ['Transaksi', 'transactions.index', 'receipt-text', 'transactions.*'],
                ['Stok', 'stock.index', 'package', 'stock.*'],
                ['Rekonsiliasi QRIS', 'recon.index', 'qr-code', 'recon.*'],
                ['Pencairan Jumat', 'payouts.index', 'calendar-days', 'payouts.*'],
                ['Refund', 'refunds.index', 'undo-2', 'refunds.*'],
            ],
            'Master data' => [
                ['Produk & penempatan', 'products.index', 'tag', 'products.*|placements.*'],
                ['Supplier', 'suppliers.index', 'store', 'suppliers.*'],
                ['Showcase', 'showcases.index', 'map-pin', 'showcases.*'],
            ],
            'Sistem' => [
                ['Laporan', 'reports.index', 'chart-column', 'reports.*'],
                ['Audit log', 'audit.index', 'history', 'audit.*'],
                ['Pengaturan', 'settings.edit', 'sliders-horizontal', 'settings.*'],
            ],
        ],
        default => [
            null => [
                ['Kasir', 'pos.index', 'shopping-cart', 'pos.*'],
                ['Riwayat transaksi', 'transactions.index', 'receipt-text', 'transactions.*'],
                ['Stok', 'stock.index', 'package', 'stock.*'],
                ['Laporan', 'reports.index', 'chart-column', 'reports.*'],
            ],
        ],
    };
    $panel = match (true) { $user->isAdmin() => 'Panel admin', $user->isDosen() => 'Panel dosen pengawas', default => 'Panel kasir' };
@endphp

{{-- Latar gelap untuk drawer HP --}}
<div x-show="mobileOpen" x-cloak x-transition.opacity.duration.150ms class="fixed inset-0 z-40 bg-overlay lg:hidden" @click="mobileOpen = false"></div>

<aside class="on-dark fixed inset-y-0 left-0 z-50 flex w-66 shrink-0 -translate-x-full flex-col bg-sidebar px-4 py-5 transition-transform duration-150 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
       :class="{ 'translate-x-0': mobileOpen, 'lg:w-[76px] lg:px-3': collapsed }"
       aria-label="Navigasi utama">
    <div class="flex items-start justify-between gap-2" :class="collapsed && 'lg:justify-center'">
        <div :class="collapsed && 'lg:hidden'">
            <div class="font-display text-[18px] font-extrabold tracking-[0.01em] text-white uppercase">Inkubasi FST</div>
            <div class="mt-1 text-caption text-sidebar-muted">{{ $panel }}</div>
        </div>
        <button type="button" class="hidden size-10 shrink-0 items-center justify-center rounded-control border border-sidebar-line text-sidebar-text lg:flex" @click="toggle()" :aria-label="collapsed ? 'Lebarkan sidebar' : 'Kecilkan sidebar'">
            <x-lucide-chevrons-left class="size-5" aria-hidden="true" x-show="!collapsed" />
            <x-lucide-chevrons-right class="size-5" aria-hidden="true" x-show="collapsed" x-cloak />
        </button>
        <button type="button" class="flex size-10 items-center justify-center rounded-control border border-sidebar-line text-sidebar-text lg:hidden" @click="mobileOpen = false" aria-label="Tutup menu">
            <x-lucide-x class="size-5" aria-hidden="true" />
        </button>
    </div>

    <nav aria-label="Menu" class="mt-6 flex-1 space-y-5 overflow-y-auto">
        @foreach ($groups as $label => $items)
            <div>
                @if ($label)
                    <div class="mb-2 px-3 text-[12px] font-bold tracking-[0.04em] text-sidebar-label uppercase" :class="collapsed && 'lg:sr-only'">{{ $label }}</div>
                @endif
                <ul class="space-y-1">
                    @foreach ($items as $item)
                        @php [$text, $route, $icon, $pattern] = $item; $badge = $item[4] ?? 0; $active = request()->routeIs(...explode('|', $pattern)); @endphp
                        <li>
                            <a href="{{ route($route) }}" @click="$store.navGuard.intercept($event)"
                               @if ($active) aria-current="page" @endif
                               title="{{ $text }}"
                               @class([
                                   'flex h-11 items-center gap-3 rounded-control px-3 text-label',
                                   'bg-white font-bold text-sidebar' => $active,
                                   'font-semibold text-sidebar-text hover:bg-sidebar-line/40' => ! $active,
                               ])
                               :class="collapsed && 'lg:justify-center lg:px-0'">
                                <x-dynamic-component :component="'lucide-'.$icon" class="size-5 shrink-0" aria-hidden="true" />
                                <span class="truncate" :class="collapsed && 'lg:sr-only'">{{ $text }}</span>
                                @if ($badge > 0)
                                    <span class="ml-auto inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-warning-soft px-2 text-caption font-bold text-warning" :class="collapsed && 'lg:hidden'">{{ $badge }}<span class="sr-only"> menunggu</span></span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div x-data="{ menu: false }" class="relative mt-4 border-t border-sidebar-line pt-4">
        <button type="button" class="flex h-[52px] w-full items-center gap-3 rounded-control px-1 text-left" @click="menu = !menu" :aria-expanded="menu" aria-haspopup="true">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary text-[15px] font-bold text-white">{{ $user->initials() }}</span>
            <span class="min-w-0" :class="collapsed && 'lg:hidden'">
                <span class="block truncate text-[15px] font-semibold text-white">{{ $user->name }}</span>
                <span class="block truncate text-caption text-sidebar-muted">{{ $user->roleLabel() }}</span>
            </span>
        </button>
        <div x-show="menu" x-cloak x-transition.duration.150ms @click.outside="menu = false"
             class="absolute bottom-16 left-0 z-10 w-56 rounded-control border border-line bg-surface p-2 shadow-lg" role="menu">
            <a href="{{ route('password.edit') }}" class="flex h-10 items-center gap-2 rounded-control px-3 text-[15px] font-semibold text-ink hover:bg-page" role="menuitem" @click="$store.navGuard.intercept($event)">
                <x-lucide-key-round class="size-[18px]" aria-hidden="true" /> Ganti password
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex h-10 w-full items-center gap-2 rounded-control px-3 text-[15px] font-semibold text-danger hover:bg-danger-tint" role="menuitem" @click="$store.navGuard.intercept($event)">
                    <x-lucide-log-out class="size-[18px]" aria-hidden="true" /> Keluar
                </button>
            </form>
        </div>
    </div>
</aside>
