{{--
    Stat card untuk banner ungu dashboard: wadah putih transparan, kartu putih berisi
    ikon gradient + nilai + keterangan, label putih di bawah.
    tone: violet | green | rose | sky | amber. href: tautan detail opsional (tombol panah serong = buka halaman).
--}}
@props(['icon', 'value', 'label', 'note' => null, 'tone' => 'violet', 'href' => null])
@php
    $gradient = match ($tone) {
        'green' => 'from-green-light to-green-deep',
        'rose' => 'from-rose-light to-rose-deep',
        'sky' => 'from-sky-light to-sky-deep',
        'amber' => 'from-amber-light to-amber-deep',
        default => 'from-violet-light to-violet-deep',
    };
@endphp
<div {{ $attributes->merge(['class' => 'rounded-2xl bg-white/15 p-1.5']) }}>
    <div class="flex items-center gap-3 rounded-[14px] bg-surface p-3 sm:p-3.5">
        <span class="flex size-12 shrink-0 items-center justify-center rounded-[14px] bg-linear-to-br {{ $gradient }} text-white shadow-soft">
            <x-icon :name="$icon" class="size-6" />
        </span>
        <div class="min-w-0">
            <p class="truncate text-[22px] leading-tight font-bold tracking-[-0.01em] text-ink">{{ $value }}</p>
            @if ($note)<p class="truncate text-[13px] text-ink-2">{{ $note }}</p>@endif
        </div>
    </div>
    <div class="flex items-center justify-between gap-2 px-2.5 pt-2 pb-1">
        <p class="truncate text-[15px] font-semibold text-white">{{ $label }}</p>
        @if ($href)
            <a href="{{ $href }}" class="on-dark flex size-7 shrink-0 items-center justify-center rounded-full text-white hover:bg-white/15" aria-label="Lihat detail {{ $label }}">
                <x-icon name="arrow-up-right" class="size-5" />
            </a>
        @endif
    </div>
</div>
