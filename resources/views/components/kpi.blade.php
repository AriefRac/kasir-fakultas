@props(['icon', 'label', 'value', 'note' => null, 'tone' => 'soft'])
@php
    $iconClasses = match ($tone) {
        'primary' => 'bg-primary text-white',
        'teal' => 'bg-teal-soft text-teal',
        'neutral' => 'bg-neutral-soft text-ink-2',
        'warning' => 'bg-warning-soft text-warning',
        default => 'bg-primary-soft text-primary',
    };
@endphp
<div {{ $attributes->merge(['class' => 'flex items-start gap-4 rounded-card border border-line bg-surface p-5']) }}>
    <span class="flex size-12 shrink-0 items-center justify-center rounded-[12px] {{ $iconClasses }}">
        <x-dynamic-component :component="'lucide-'.$icon" class="size-6" aria-hidden="true" />
    </span>
    <div class="min-w-0">
        <p class="text-[14px] text-ink-2">{{ $label }}</p>
        <p class="mt-0.5 text-kpi leading-tight font-extrabold">{{ $value }}</p>
        @if ($note)<p class="mt-0.5 text-caption text-ink-3">{{ $note }}</p>@endif
    </div>
</div>
