@php
    $user = auth()->user();
    $role = match (true) { $user->isAdmin() => 'admin', $user->isDosen() => 'dosen', default => 'kasir' };
    $badges = [
        'approvals' => $pendingApprovals ?? 0,
    ];
    $groups = config("navigation.{$role}", []);
    $panel = match ($role) { 'admin' => 'Panel admin', 'dosen' => 'Panel dosen pengawas', default => 'Panel kasir' };
@endphp

{{-- Latar gelap drawer HP: klik untuk menutup --}}
<div x-show="mobileOpen" x-cloak x-transition.opacity.duration.150ms class="fixed inset-0 z-40 bg-overlay lg:hidden" @click="mobileOpen = false" aria-hidden="true"></div>

<aside id="sidebar" class="fixed inset-y-0 left-0 z-50 flex w-64 shrink-0 -translate-x-full flex-col bg-surface px-4 py-5 shadow-pop transition-[transform,width] duration-150 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 lg:shadow-none"
       :class="{ 'translate-x-0': mobileOpen, 'lg:w-[76px] lg:px-3': collapsed }"
       aria-label="Navigasi utama">
    <div class="flex items-center justify-between gap-2" :class="collapsed && 'lg:flex-col'">
        <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2.5 rounded-control" @click="$store.navGuard.intercept($event)">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-[12px] bg-linear-to-br from-brand-400 to-brand-600 text-white">
                <x-icon name="store" class="size-5" />
            </span>
            <span class="min-w-0" :class="collapsed && 'lg:sr-only'">
                <span class="block truncate text-[19px] leading-tight font-extrabold tracking-[-0.01em] text-ink">Inkubasi FST</span>
                <span class="block truncate text-[12px] text-ink-3">{{ $panel }}</span>
            </span>
        </a>
        <button type="button" class="hidden size-9 shrink-0 items-center justify-center rounded-control text-ink-3 hover:bg-page hover:text-ink lg:flex" @click="toggle()" :aria-label="collapsed ? 'Lebarkan sidebar' : 'Kecilkan sidebar'" :aria-expanded="!collapsed" aria-controls="sidebar">
            <x-icon name="chevrons-left" class="size-5" x-show="!collapsed" />
            <x-icon name="chevrons-right" class="size-5" x-show="collapsed" x-cloak />
        </button>
        <button type="button" class="flex size-9 items-center justify-center rounded-control text-ink-3 hover:bg-page lg:hidden" @click="mobileOpen = false" aria-label="Tutup menu">
            <x-icon name="x" class="size-5" />
        </button>
    </div>

    {{-- Cari menu (filter di sisi klien, Ctrl/⌘ K) --}}
    <div class="relative mt-5" :class="collapsed && 'lg:hidden'">
        <label for="menu-search" class="sr-only">Cari menu</label>
        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-[18px] -translate-y-1/2 text-ink-3" />
        <input id="menu-search" x-ref="menuSearch" type="search" x-model="menuQuery" autocomplete="off" placeholder="Cari menu"
               @keydown.escape.stop="menuQuery = ''; $el.blur()"
               class="h-11 w-full rounded-control border border-line-chip bg-surface pr-14 pl-10 text-[15px] text-ink placeholder:text-ink-3 focus:border-primary focus:ring-4 focus:ring-primary/15 focus:outline-none">
        <kbd class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 rounded-md bg-page px-1.5 py-0.5 font-sans text-[12px] font-semibold text-ink-3" aria-hidden="true">⌘K</kbd>
    </div>

    <nav aria-label="Menu" class="-mx-1 mt-4 flex-1 overflow-y-auto px-1" x-init="menuLabels = @js(collect($groups)->flatten(1)->pluck('label')->values())">
        @foreach ($groups as $label => $items)
            <div @class(['pt-4 mt-4 border-t border-line' => ! $loop->first])
                 x-show="@js(array_column($items, 'label')).some(l => matchesMenu(l))">
                <div class="mb-2 px-3 text-[13px] font-medium text-ink-3" :class="collapsed && 'lg:sr-only'">{{ $label !== '' ? $label : 'Menu' }}</div>
                <ul class="space-y-1">
                    @foreach ($items as $item)
                        @php
                            $active = request()->routeIs(...explode('|', $item['active']));
                            $badge = isset($item['badge']) ? ($badges[$item['badge']] ?? 0) : 0;
                        @endphp
                        <li x-show="matchesMenu(@js($item['label']))">
                            <a href="{{ route($item['route']) }}" @click="$store.navGuard.intercept($event)"
                               @if ($active) aria-current="page" @endif
                               title="{{ $item['label'] }}"
                               @class([
                                   'group flex h-11 items-center gap-3 rounded-control px-3 text-[15px] transition-colors duration-150',
                                   'bg-page font-semibold text-ink' => $active,
                                   'font-medium text-ink-2 hover:bg-page hover:text-ink' => ! $active,
                               ])
                               :class="collapsed && 'lg:justify-center lg:px-0'">
                                <x-icon :name="$item['icon']" @class(['size-5 shrink-0', 'text-primary' => $active, 'text-ink-3 group-hover:text-ink-2' => ! $active]) />
                                <span class="truncate" :class="collapsed && 'lg:sr-only'">{{ $item['label'] }}</span>
                                @if ($badge > 0)
                                    <span class="ml-auto inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-neutral-soft px-2 text-[12px] font-semibold text-ink-2" :class="collapsed && 'lg:hidden'">{{ $badge }}<span class="sr-only"> menunggu</span></span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
        <p x-show="!hasMenuMatch" x-cloak class="px-3 py-6 text-center text-caption text-ink-3">Menu tidak ditemukan.</p>
    </nav>
</aside>
