{{-- Kartu putih. icon: ikon opsional di kotak bergaris sebelah judul (gaya "Sales Overview"). --}}
@props(['title' => null, 'subtitle' => null, 'flush' => false, 'icon' => null])
@php $headingId = $title ? 'card-'.\Illuminate\Support\Str::slug($title).'-'.substr(md5($title.($subtitle ?? '')), 0, 6) : null; @endphp
<section {{ $attributes->merge(['class' => 'rounded-card bg-surface shadow-soft '.($flush ? 'overflow-hidden' : 'p-5 sm:p-6')]) }} @if ($headingId) aria-labelledby="{{ $headingId }}" @endif>
    @if ($title || isset($actions))
        <div @class(['flex flex-wrap items-start justify-between gap-3', 'mb-4' => ! $flush, 'px-5 py-4 sm:px-6' => $flush])>
            <div class="flex min-w-0 items-center gap-3">
                @if ($icon)
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-control border border-line text-ink-2"><x-icon :name="$icon" class="size-5" /></span>
                @endif
                <div class="min-w-0">
                    @if ($title)<h2 id="{{ $headingId }}" class="text-[18px] font-bold tracking-[-0.01em]">{{ $title }}</h2>@endif
                    @if ($subtitle)<p class="mt-0.5 text-caption text-ink-3">{{ $subtitle }}</p>@endif
                </div>
            </div>
            @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
        </div>
    @endif
    @if ($flush)<div class="overflow-x-auto [&_table_tbody_tr]:transition-colors [&_table_tbody_tr:hover]:bg-page/60 [&_table_tbody_tr:last-child>td]:border-b-0">{{ $slot }}</div>@else{{ $slot }}@endif
</section>
