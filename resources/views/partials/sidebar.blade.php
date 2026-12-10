@php
    $user = auth()->user();
    $role = match (true) { $user->isAdmin() => 'admin', $user->isDosen() => 'dosen', default => 'kasir' };
    $badges = [
        'approvals' => $pendingApprovals ?? 0,
    ];
    $groups = config("navigation.{$role}", []);
    $activeGroupKey = collect($groups)->search(fn ($items) => collect($items)->contains(fn ($item) => request()->routeIs(...explode('|', $item['active']))));
    $activeGroup = $activeGroupKey === false ? '' : (string) $activeGroupKey;
    $firstNamedGroup = collect(array_keys($groups))->first(fn ($key) => $key !== '');
    $panel = match ($role) { 'admin' => 'Panel admin', 'dosen' => 'Panel dosen pengawas', default => 'Panel kasir' };
@endphp

{{-- Latar gelap drawer HP: klik untuk menutup --}}
<div x-show="mobileOpen" x-cloak x-transition.opacity.duration.150ms class="fixed inset-0 z-40 bg-overlay md:hidden" @click="mobileOpen = false" aria-hidden="true"></div>

<aside id="sidebar" class="fixed inset-y-0 right-0 z-50 flex w-64 shrink-0 translate-x-full flex-col bg-surface px-4 py-5 shadow-pop transition-[transform,width] duration-150 md:sticky md:top-0 md:right-auto md:left-0 md:h-screen md:translate-x-0 md:shadow-none"
       :class="{ 'max-md:!translate-x-0': mobileOpen, 'md:w-[76px] md:px-3': rail }"
       aria-label="Navigasi utama">
    <div class="flex items-center justify-between gap-2" :class="rail && 'md:justify-center'">
        <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2.5 rounded-control" @click="$store.navGuard.intercept($event)">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-[12px] bg-linear-to-br from-brand-400 to-brand-600 text-white">
                <x-icon name="store" class="size-5" />
            </span>
            <span class="min-w-0" :class="rail && 'md:sr-only'">
                <span class="block truncate text-[19px] leading-tight font-extrabold tracking-[-0.01em] text-ink">Inkubasi FST</span>
                <span class="block truncate text-[12px] text-ink-3">{{ $panel }}</span>
            </span>
        </a>
        {{-- Kecilkan/lebarkan (desktop): bulatan di tepi kanan sidebar, sejajar logo --}}
        <button type="button" class="absolute top-7 -right-3.5 z-10 hidden size-7 items-center justify-center rounded-full border border-line bg-surface text-ink-3 shadow-soft hover:border-primary-line hover:text-primary lg:flex"
                @click="toggle()" :aria-label="collapsed ? 'Lebarkan sidebar' : 'Kecilkan sidebar'" :title="collapsed ? 'Lebarkan sidebar' : 'Kecilkan sidebar'" :aria-expanded="!collapsed" aria-controls="sidebar">
            <x-icon name="panel-left-close" class="size-4" x-show="!collapsed" />
            <x-icon name="panel-left-open" class="size-4" x-show="collapsed" x-cloak />
        </button>
        <button type="button" class="flex size-9 items-center justify-center rounded-control text-ink-3 hover:bg-page md:hidden" @click="mobileOpen = false" aria-label="Tutup menu">
            <x-icon name="x" class="size-5" />
        </button>
    </div>

    {{-- Cari menu (filter di sisi klien) --}}
    <div class="relative mt-5" :class="rail && 'md:hidden'">
        <label for="menu-search" class="sr-only">Cari menu</label>
        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-[18px] -translate-y-1/2 text-ink-3" />
        <input id="menu-search" type="search" x-model="menuQuery" autocomplete="off" placeholder="Cari menu"
               @keydown.escape.stop="menuQuery = ''; $el.blur()"
               class="h-11 w-full rounded-control border border-line-chip bg-surface pr-3 pl-10 text-[15px] text-ink placeholder:text-ink-3 focus:border-primary focus:ring-4 focus:ring-primary/15 focus:outline-none">
    </div>

    <nav aria-label="Menu" class="-mx-1 mt-4 flex-1 overflow-y-auto px-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
         x-init="menuLabels = @js(collect($groups)->flatten(1)->pluck('label')->values()); @if ($activeGroup !== '') openGroups.includes(@js($activeGroup)) || openGroups.push(@js($activeGroup)) @endif">
        @foreach ($groups as $label => $items)
            @php $groupId = 'menu-group-'.\Illuminate\Support\Str::slug($label !== '' ? $label : 'utama'); @endphp
            <div @class(['mt-3 border-t border-line pt-3' => $label === $firstNamedGroup, 'mt-1' => $label !== '' && $label !== $firstNamedGroup])
                 x-show="@js(array_column($items, 'label')).some(l => matchesMenu(l))">
                @if ($label === '')
                    <div class="mb-1 px-3 py-1.5 text-[13px] font-medium text-ink-3" :class="rail && 'md:sr-only'">Menu</div>
                @else
                    <button type="button" @click="toggleGroup(@js($label))" :aria-expanded="isGroupOpen(@js($label))" aria-controls="{{ $groupId }}"
                            class="flex h-9 w-full items-center justify-between gap-2 rounded-control px-3 text-[13px] font-medium text-ink-3 hover:bg-page hover:text-ink"
                            :class="rail && 'md:sr-only'">
                        <span>{{ $label }}</span>
                        <span class="transition-transform duration-150" :class="isGroupOpen(@js($label)) || '-rotate-90'"><x-icon name="chevron-down" class="size-4" /></span>
                    </button>
                @endif
                <ul id="{{ $groupId }}" class="space-y-1" @if ($label !== '') x-show="isGroupOpen(@js($label))" x-transition.opacity.duration.150ms @if ($label !== $activeGroup) x-cloak @endif @endif>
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
                                   'bg-primary-soft font-semibold text-primary' => $active,
                                   'font-medium text-ink-2 hover:bg-page hover:text-ink' => ! $active,
                               ])
                               :class="rail && 'md:justify-center md:px-0'">
                                <x-icon :name="$item['icon']" @class(['size-5 shrink-0', 'text-primary' => $active, 'text-ink-3 group-hover:text-ink-2' => ! $active]) />
                                <span class="truncate" :class="rail && 'md:sr-only'">{{ $item['label'] }}</span>
                                @if ($badge > 0)
                                    <span class="ml-auto inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-primary px-2 text-[12px] font-semibold text-white" :class="rail && 'md:hidden'">{{ $badge }}<span class="sr-only"> menunggu</span></span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
        <p x-show="!hasMenuMatch" x-cloak class="px-3 py-6 text-center text-caption text-ink-3">Menu tidak ditemukan.</p>
    </nav>

    {{-- Menu akun: avatar, nama, peran; dropdown membuka ke atas --}}
    <div data-sidebar-profile class="relative mt-3 border-t border-line pt-3" x-data="{ open: false }" @keydown.escape="open = false">
        <button type="button" class="flex h-12 w-full min-w-0 items-center gap-2.5 rounded-control px-2 text-left hover:bg-page"
                :class="rail && 'md:justify-center md:px-0'" @click="open = !open" :aria-expanded="open" aria-haspopup="true">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-linear-to-br from-brand-400 to-brand-600 text-[14px] font-bold text-white" aria-hidden="true">{{ $user->initials() }}</span>
            <span class="min-w-0 flex-1" :class="rail && 'md:sr-only'">
                <span class="block truncate text-[14px] leading-tight font-semibold text-ink">{{ $user->name }}</span>
                <span class="block truncate text-[12px] leading-tight text-ink-3">{{ $user->roleLabel() }}</span>
            </span>
            <span class="sr-only">Menu akun</span>
            <x-icon name="chevron-up" class="size-4 shrink-0 text-ink-3" x-bind:class="rail && 'md:hidden'" />
        </button>
        <div x-show="open" x-cloak x-transition.duration.150ms @click.outside="open = false"
             class="absolute bottom-full left-0 z-10 mb-2 w-60 rounded-2xl border border-line bg-surface p-2 shadow-pop" role="menu">
            <div class="px-3 pt-1 pb-2" x-show="rail">
                <p class="truncate text-[14px] font-semibold">{{ $user->name }}</p>
                <p class="truncate text-[12px] text-ink-3">{{ $user->roleLabel() }}</p>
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
</aside>
