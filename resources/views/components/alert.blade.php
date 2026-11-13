@props(['tone' => 'info', 'title' => null])
@php
    [$classes, $iconClasses, $icon] = match ($tone) {
        'warning' => ['border-warning-line bg-warning-soft text-warning', 'text-warning', 'triangle-alert'],
        'danger' => ['border-danger-line bg-danger-tint text-danger', 'text-danger', 'circle-alert'],
        'success' => ['border-success/20 bg-success-soft text-success', 'text-success', 'circle-check'],
        'lock' => ['border-primary-line bg-primary-soft text-ink-2', 'text-primary', 'lock'],
        default => ['border-primary-line bg-primary-soft text-ink-2', 'text-primary', 'info'],
    };
@endphp
<div {{ $attributes->merge(['class' => 'flex gap-3 rounded-2xl border px-4 py-3.5 text-[15px] '.$classes]) }}>
    <x-icon :name="$icon" class="mt-0.5 size-[18px] shrink-0 {{ $iconClasses }}" />
    <div class="min-w-0 flex-1">
        @if ($title)<p class="font-bold">{{ $title }}</p>@endif
        {{ $slot }}
    </div>
</div>
