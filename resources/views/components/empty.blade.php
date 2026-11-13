@props(['icon' => 'inbox', 'title' => 'Belum ada data'])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center gap-2 px-6 py-12 text-center']) }}>
    <span class="flex size-12 items-center justify-center rounded-[12px] bg-neutral-soft text-ink-3">
        <x-dynamic-component :component="'lucide-'.$icon" class="size-6" aria-hidden="true" />
    </span>
    <p class="font-bold">{{ $title }}</p>
    @if (trim($slot) !== '')<p class="max-w-md text-[15px] text-ink-3">{{ $slot }}</p>@endif
</div>
