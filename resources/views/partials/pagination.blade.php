@if ($paginator->hasPages())
    <nav class="mt-4 flex items-center justify-between gap-3" aria-label="Halaman">
        <p class="text-caption text-ink-3">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
        </p>
        <div class="flex gap-2">
            @if ($paginator->onFirstPage())
                <span class="inline-flex h-10 items-center rounded-control bg-line px-4 text-label font-bold text-ink-3">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex h-10 items-center rounded-control border border-line-input bg-surface px-4 text-label font-bold text-ink" rel="prev">Sebelumnya</a>
            @endif
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex h-10 items-center rounded-control border border-line-input bg-surface px-4 text-label font-bold text-ink" rel="next">Berikutnya</a>
            @else
                <span class="inline-flex h-10 items-center rounded-control bg-line px-4 text-label font-bold text-ink-3">Berikutnya</span>
            @endif
        </div>
    </nav>
@endif
