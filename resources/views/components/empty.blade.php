@props(['icon' => 'inbox', 'title' => 'Belum ada data'])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center gap-2 px-6 py-12 text-center']) }}>
    <span class="mb-1 flex size-14 items-center justify-center rounded-2xl bg-page text-ink-3">
        <x-icon :name="$icon" class="size-6" />
    </span>
    <p class="font-bold">{{ $title }}</p>
    @if (trim($slot) !== '')<p class="max-w-md text-[15px] text-ink-3">{{ $slot }}</p>@endif
</div>
