@props(['title' => null, 'subtitle' => null, 'flush' => false])
@php $headingId = $title ? 'card-'.\Illuminate\Support\Str::slug($title).'-'.substr(md5($title.($subtitle ?? '')), 0, 6) : null; @endphp
<section {{ $attributes->merge(['class' => 'rounded-card border border-line bg-surface '.($flush ? 'overflow-hidden' : 'p-5 sm:p-6')]) }} @if ($headingId) aria-labelledby="{{ $headingId }}" @endif>
    @if ($title || isset($actions))
        <div @class(['flex flex-wrap items-start justify-between gap-3', 'mb-4' => ! $flush, 'px-5 py-4 sm:px-6' => $flush])>
            <div>
                @if ($title)<h2 id="{{ $headingId }}" class="text-[18px] font-extrabold">{{ $title }}</h2>@endif
                @if ($subtitle)<p class="mt-0.5 text-caption text-ink-3">{{ $subtitle }}</p>@endif
            </div>
            @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
        </div>
    @endif
    @if ($flush)<div class="overflow-x-auto">{{ $slot }}</div>@else{{ $slot }}@endif
</section>
