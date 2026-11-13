@props(['tone' => 'info', 'title' => null])
@php
    [$classes, $icon] = match ($tone) {
        'warning' => ['border-warning-line bg-warning-soft text-warning', 'triangle-alert'],
        'danger' => ['border-danger-line bg-danger-tint text-danger', 'circle-alert'],
        'success' => ['border-line bg-success-soft text-success', 'check'],
        'lock' => ['border-primary-line bg-primary-soft text-ink-2', 'lock'],
        default => ['border-primary-line bg-primary-soft text-ink-2', 'info'],
    };
@endphp
<div {{ $attributes->merge(['class' => 'flex gap-3 rounded-control border px-4 py-3 text-[15px] '.$classes]) }}>
    <x-dynamic-component :component="'lucide-'.$icon" class="mt-0.5 size-[18px] shrink-0" aria-hidden="true" />
    <div class="min-w-0 flex-1">
        @if ($title)<p class="font-bold">{{ $title }}</p>@endif
        {{ $slot }}
    </div>
</div>
