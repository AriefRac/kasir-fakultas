@props(['tone' => 'neutral', 'icon' => null])
@php
    $tones = [
        'success' => 'bg-success-soft text-success',
        'warning' => 'bg-warning-soft text-warning',
        'danger' => 'bg-danger-soft text-danger',
        'neutral' => 'bg-neutral-soft text-ink-2',
        'info' => 'bg-cold-soft text-cold',
        'primary' => 'bg-primary text-white',
        'soft' => 'bg-primary-soft text-primary',
        'teal' => 'bg-teal-soft text-teal',
    ];
    $defaultIcons = ['success' => 'check', 'warning' => 'clock', 'danger' => 'circle-alert'];
    $icon ??= $defaultIcons[$tone] ?? null;
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex h-7 items-center gap-1.5 rounded-full px-3 text-caption font-bold whitespace-nowrap '.($tones[$tone] ?? $tones['neutral'])]) }}>
    @if ($icon)<x-dynamic-component :component="'lucide-'.$icon" class="size-3.5" aria-hidden="true" />@endif
    {{ $slot }}
</span>
