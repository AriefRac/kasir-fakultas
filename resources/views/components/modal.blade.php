{{--
    Modal umum (Alpine). Buka dengan event window `open-modal` berisi nama modal:
        <x-button type="button" @click="$dispatch('open-modal', 'hapus-produk')">Hapus</x-button>
        <x-modal name="hapus-produk" title="Hapus produk?" tone="danger">…<x-slot:footer>…</x-slot:footer></x-modal>
    Atau kendalikan dari luar lewat prop `show` (ekspresi Alpine), mis. show="open".
    tone: info | warning | danger (ikon di samping judul), null = tanpa ikon.
--}}
@props(['name' => null, 'title', 'tone' => null, 'show' => null, 'maxWidth' => '440px'])
@php
    $dialogId = 'modal-'.($name ?? substr(md5($title), 0, 8));
    [$toneClasses, $toneIcon] = match ($tone) {
        'danger' => ['bg-danger-soft text-danger', 'triangle-alert'],
        'warning' => ['bg-warning-soft text-warning', 'triangle-alert'],
        'info' => ['bg-primary-soft text-primary', 'info'],
        default => [null, null],
    };
    $openExpr = $show ?? 'open';
@endphp
<div @if ($show === null) x-data="{ open: false }" x-on:open-modal.window="$event.detail === @js($name) && (open = true)" x-on:close-modal.window="$event.detail === @js($name) && (open = false)" @endif
     {{ $attributes->merge(['class' => 'contents']) }}>
    <template x-teleport="body">
        <div x-show="{{ $openExpr }}" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center bg-overlay p-4" role="dialog" aria-modal="true" aria-labelledby="{{ $dialogId }}-title"
             @keydown.escape.window="{{ $openExpr }} = false">
            <div x-show="{{ $openExpr }}" x-transition.duration.150ms x-trap.noscroll="{{ $openExpr }}" @click.outside="{{ $openExpr }} = false"
                 class="w-full rounded-panel bg-surface p-6 shadow-pop" style="max-width: {{ $maxWidth }}">
                <div class="flex items-start gap-3">
                    @if ($toneIcon)
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-control {{ $toneClasses }}"><x-icon :name="$toneIcon" class="size-5" /></span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <h2 id="{{ $dialogId }}-title" class="text-[18px] font-bold">{{ $title }}</h2>
                        <div class="mt-1 text-[15px] text-ink-2">{{ $slot }}</div>
                    </div>
                </div>
                @isset($footer)
                    <div class="mt-6 flex flex-wrap justify-between gap-3">{{ $footer }}</div>
                @endisset
            </div>
        </div>
    </template>
</div>
