@php
    $user = auth()->user();
    $role = match (true) { $user->isAdmin() => 'admin', $user->isDosen() => 'dosen', default => 'kasir' };
    $badges = ['approvals' => $pendingApprovals ?? 0];
@endphp
{{-- Menu bawah HP: 4 menu utama + "Lainnya" yang membuka laci sidebar --}}
<nav aria-label="Navigasi bawah" class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-surface/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-md md:hidden">
    <ul class="grid h-16 grid-cols-5">
        @foreach (config("navigation.mobile.{$role}", []) as $item)
            @php
                $active = request()->routeIs(...explode('|', $item['active']));
                $badge = isset($item['badge']) ? ($badges[$item['badge']] ?? 0) : 0;
            @endphp
            <li>
                <a href="{{ route($item['route']) }}" @click="$store.navGuard.intercept($event)"
                   @if ($active) aria-current="page" @endif
                   @class([
                       'relative flex h-full flex-col items-center justify-center gap-1 text-[11px] leading-none',
                       'font-semibold text-primary' => $active,
                       'font-medium text-ink-3 hover:text-ink' => ! $active,
                   ])>
                    <x-icon :name="$item['icon']" class="size-[22px]" />
                    <span class="max-w-full truncate px-1">{{ $item['label'] }}</span>
                    @if ($badge > 0)
                        <span class="absolute top-2 left-1/2 ml-1.5 inline-flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-danger px-1 text-[11px] font-semibold text-white ring-2 ring-surface">{{ $badge }}<span class="sr-only"> menunggu</span></span>
                    @endif
                </a>
            </li>
        @endforeach
        <li>
            <button type="button" class="flex h-full w-full flex-col items-center justify-center gap-1 text-[11px] leading-none font-medium text-ink-3 hover:text-ink"
                    @click="mobileOpen = true" aria-controls="sidebar" :aria-expanded="mobileOpen">
                <x-icon name="menu" class="size-[22px]" />
                <span>Lainnya</span>
            </button>
        </li>
    </ul>
</nav>
