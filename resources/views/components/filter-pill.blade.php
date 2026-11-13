{{--
    Pil filter/tab berbasis tautan. Bungkus beberapa pil dalam elemen dengan class "pill-group".
    countTone: neutral | warning (jumlah yang menunggu tindakan).
    current: "pressed" (filter, aria-pressed) | "page" (navigasi bagian, aria-current).
--}}
@props(['href', 'active' => false, 'count' => null, 'countTone' => 'neutral', 'current' => 'pressed', 'icon' => null])
<a href="{{ $href }}"
   @if ($current === 'page') @if ($active) aria-current="page" @endif @else aria-pressed="{{ $active ? 'true' : 'false' }}" @endif
   {{ $attributes->class([
       'inline-flex h-10 items-center gap-2 rounded-full px-4 text-[14px] font-semibold whitespace-nowrap transition-colors duration-150',
       'bg-primary text-white shadow-soft' => $active,
       'text-ink-2 hover:bg-page hover:text-ink' => ! $active,
   ]) }}>
    @if ($icon)<x-icon :name="$icon" class="size-4" />@endif
    {{ $slot }}
    @if ($count !== null)
        <span @class(['inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[12px] font-semibold', 'bg-white/20 text-white' => $active, 'bg-page text-ink-3' => ! $active && $countTone !== 'warning', 'bg-warning-soft text-warning' => ! $active && $countTone === 'warning'])>{{ $count }}</span>
    @endif
</a>
