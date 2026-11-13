{{-- variant: primary | secondary | ghost | soft | danger | danger-solid | text --}}
@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'icon' => null, 'type' => 'submit', 'disabled' => false])
@php
    $sizes = [
        'sm' => 'h-9 px-3.5 text-[14px]',
        'md' => 'h-11 px-5 text-[15px]',
        'lg' => 'h-12 px-6 text-label',
        'xl' => 'h-14 px-6 text-[17px]',
    ];
    $variants = [
        'primary' => 'bg-primary text-white shadow-soft hover:bg-primary-hover',
        'secondary' => 'border border-line-chip bg-surface text-ink shadow-soft hover:bg-page',
        'ghost' => 'bg-transparent text-ink-2 hover:bg-page hover:text-ink',
        'soft' => 'bg-primary-soft text-primary hover:bg-brand-100',
        'danger' => 'border border-danger-line bg-surface text-danger hover:bg-danger-tint',
        'danger-solid' => 'bg-danger text-white shadow-soft hover:opacity-90',
        'text' => 'bg-transparent px-2 text-primary hover:bg-primary-soft',
    ];
    $base = 'inline-flex shrink-0 items-center justify-center gap-2 rounded-control font-semibold whitespace-nowrap transition-colors duration-150';
    $classes = $disabled
        ? $base.' '.$sizes[$size].' cursor-not-allowed bg-neutral-soft text-ink-3'
        : $base.' '.$sizes[$size].' '.($variants[$variant] ?? $variants['primary']);
@endphp
@if ($href && ! $disabled)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-icon :name="$icon" class="size-[18px]" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-icon :name="$icon" class="size-[18px]" />@endif
        {{ $slot }}
    </button>
@endif
