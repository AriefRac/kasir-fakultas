@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'icon' => null, 'type' => 'submit', 'disabled' => false])
@php
    $sizes = [
        'sm' => 'h-10 px-4 text-[15px]',
        'md' => 'h-12 px-5 text-label',
        'lg' => 'h-[52px] px-6 text-label',
        'xl' => 'h-14 px-6 text-[17px]',
    ];
    $variants = [
        'primary' => 'bg-primary text-white hover:bg-primary-hover',
        'secondary' => 'border border-line-input bg-surface text-ink hover:bg-page',
        'soft' => 'border border-primary-line bg-primary-soft text-primary hover:bg-primary-line/50',
        'danger' => 'border border-danger bg-surface text-danger hover:bg-danger-tint',
        'danger-solid' => 'bg-danger text-white hover:opacity-90',
        'text' => 'bg-transparent px-2 text-primary hover:bg-primary-soft',
    ];
    $base = 'inline-flex shrink-0 items-center justify-center gap-2 rounded-control font-bold whitespace-nowrap transition-colors duration-150';
    $classes = $disabled
        ? $base.' '.$sizes[$size].' cursor-not-allowed bg-line text-ink-3'
        : $base.' '.$sizes[$size].' '.$variants[$variant];
@endphp
@if ($href && ! $disabled)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-dynamic-component :component="'lucide-'.$icon" class="size-[18px]" aria-hidden="true" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-dynamic-component :component="'lucide-'.$icon" class="size-[18px]" aria-hidden="true" />@endif
        {{ $slot }}
    </button>
@endif
