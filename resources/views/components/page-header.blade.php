@props(['title', 'subtitle' => null, 'back' => null])
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" class="mb-2 inline-flex items-center gap-1 text-[15px] font-semibold text-primary hover:underline">
                <x-lucide-arrow-left class="size-4" aria-hidden="true" /> Kembali
            </a>
        @endif
        <h1 class="text-[26px] leading-tight font-extrabold tracking-[-0.01em] sm:text-[30px]">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-1 text-ink-2">{{ $subtitle }}</p>@endif
    </div>
    @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
</div>
