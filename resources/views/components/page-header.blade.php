@props(['title', 'subtitle' => null, 'back' => null])
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" class="mb-2 inline-flex items-center gap-1 rounded-control text-[14px] font-semibold text-primary hover:underline">
                <x-icon name="arrow-left" class="size-4" /> Kembali
            </a>
        @endif
        <h1 class="text-[24px] leading-tight font-bold tracking-[-0.02em] sm:text-[28px]">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-1 text-[15px] text-ink-2">{{ $subtitle }}</p>@endif
    </div>
    @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
</div>
