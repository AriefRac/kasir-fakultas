{{-- View paginasi bawaan aplikasi (Paginator::defaultView di AppServiceProvider). --}}
@if ($paginator->hasPages())
    @php
        $isLengthAware = $paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
        $base = 'inline-flex h-10 min-w-10 items-center justify-center gap-1 rounded-control px-3 text-[14px] font-semibold transition-colors duration-150';
        $idle = $base.' border border-line-chip bg-surface text-ink hover:bg-page';
        $off = $base.' cursor-not-allowed bg-neutral-soft text-ink-3';
    @endphp
    <nav class="mt-4 flex flex-wrap items-center justify-between gap-3" aria-label="Halaman">
        <p class="text-caption text-ink-3">
            @if ($isLengthAware)
                Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
            @else
                Halaman {{ $paginator->currentPage() }}
            @endif
        </p>
        <div class="flex flex-wrap items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="{{ $off }}" aria-disabled="true"><x-icon name="chevron-left" class="size-4" /> Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="{{ $idle }}" rel="prev"><x-icon name="chevron-left" class="size-4" /> Sebelumnya</a>
            @endif

            @if ($isLengthAware && isset($elements))
                <span class="hidden items-center gap-1.5 sm:flex">
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span class="px-1 text-ink-3" aria-hidden="true">…</span>
                        @elseif (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span class="{{ $base }} bg-primary text-white" aria-current="page">{{ $page }}</span>
                                @else
                                    <a href="{{ $url }}" class="{{ $idle }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach
                </span>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="{{ $idle }}" rel="next">Berikutnya <x-icon name="chevron-right" class="size-4" /></a>
            @else
                <span class="{{ $off }}" aria-disabled="true">Berikutnya <x-icon name="chevron-right" class="size-4" /></span>
            @endif
        </div>
    </nav>
@endif
