{{-- Kartu angka ringkas di area konten. Untuk banner ungu dashboard pakai x-stat-card. --}}
@props(['icon', 'label', 'value', 'note' => null, 'tone' => 'soft'])
@php
    $iconClasses = match ($tone) {
        'primary' => 'bg-linear-to-br from-violet-light to-violet-deep text-white',
        'teal' => 'bg-linear-to-br from-green-light to-green-deep text-white',
        'neutral' => 'bg-linear-to-br from-sky-light to-sky-deep text-white',
        'warning' => 'bg-linear-to-br from-amber-light to-amber-deep text-white',
        'danger' => 'bg-linear-to-br from-rose-light to-rose-deep text-white',
        default => 'bg-primary-soft text-primary',
    };
@endphp
<div {{ $attributes->merge(['class' => 'flex items-start gap-4 rounded-card bg-surface p-5 shadow-soft']) }}>
    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl {{ $iconClasses }}">
        <x-icon :name="$icon" class="size-6" />
    </span>
    <div class="min-w-0">
        <p class="text-[14px] text-ink-2">{{ $label }}</p>
        <p class="mt-0.5 text-kpi leading-tight font-bold tracking-[-0.01em]">{{ $value }}</p>
        @if ($note)<p class="mt-0.5 text-caption text-ink-3">{{ $note }}</p>@endif
    </div>
</div>
