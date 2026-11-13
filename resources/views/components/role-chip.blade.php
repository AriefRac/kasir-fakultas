@props(['user'])
@php
    [$classes, $icon] = match (true) {
        $user->isPortal() => ['bg-neutral-soft text-ink-2', 'globe'],
        $user->isAdmin() => ['bg-primary text-white', 'shield'],
        $user->isDosen() => ['bg-teal-soft text-teal', 'circle-check'],
        default => ['bg-primary-soft text-primary', 'shopping-cart'],
    };
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex h-7 items-center gap-1.5 rounded-full px-2.5 text-caption font-semibold whitespace-nowrap '.$classes]) }}>
    <x-icon :name="$icon" class="size-3.5" />
    {{ $user->roleLabel() }}
</span>
