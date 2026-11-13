{{--
    Modal konfirmasi berbasis form (design.md §5 Modal, jenis 1–3).
    variant: default | danger. reason: nama field alasan (wajib) jika diisi.
--}}
@props([
    'action',
    'title',
    'method' => 'POST',
    'variant' => 'default',
    'confirm' => 'Ya, lanjutkan',
    'reason' => null,
    'reasonLabel' => 'Alasan',
    'reasonRequired' => true,
    'triggerVariant' => null,
    'triggerSize' => 'sm',
    'triggerIcon' => null,
    'trigger' => 'Lanjutkan',
    'fields' => [],
])
@php $dialogId = 'dlg-'.substr(md5($action.$title.$confirm), 0, 8); @endphp
<div x-data="{ open: false }" class="inline-block">
    <x-button type="button" :variant="$triggerVariant ?? ($variant === 'danger' ? 'danger' : 'soft')" :size="$triggerSize" :icon="$triggerIcon" @click="open = true">{{ $trigger }}</x-button>

    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center bg-overlay p-4" role="dialog" aria-modal="true" aria-labelledby="{{ $dialogId }}-title" @keydown.escape.window="open = false">
            <div x-show="open" x-transition.duration.150ms x-trap.noscroll="open" @click.outside="open = false" class="w-full max-w-[440px] rounded-panel bg-surface p-6 shadow-xl">
                <form method="POST" action="{{ $action }}" enctype="multipart/form-data">
                    @csrf
                    @if (strtoupper($method) !== 'POST') @method($method) @endif
                    @foreach ($fields as $fieldName => $fieldValue)
                        <input type="hidden" name="{{ $fieldName }}" value="{{ $fieldValue }}">
                    @endforeach
                    <div class="flex items-start gap-3">
                        <span @class(['flex size-10 shrink-0 items-center justify-center rounded-control', 'bg-danger-soft text-danger' => $variant === 'danger', 'bg-primary-soft text-primary' => $variant !== 'danger'])>
                            @if ($variant === 'danger')<x-lucide-triangle-alert class="size-5" aria-hidden="true" />@else<x-lucide-info class="size-5" aria-hidden="true" />@endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 id="{{ $dialogId }}-title" class="text-[18px] font-extrabold">{{ $title }}</h2>
                            <div class="mt-1 text-[15px] text-ink-2">{{ $slot }}</div>
                        </div>
                    </div>
                    @if ($reason)
                        <div class="mt-4">
                            <label for="{{ $dialogId }}-reason" class="form-label">{{ $reasonLabel }}</label>
                            <textarea id="{{ $dialogId }}-reason" name="{{ $reason }}" rows="3" class="form-control" @required($reasonRequired)></textarea>
                        </div>
                    @endif
                    <div class="mt-6 flex justify-between gap-3">
                        <x-button variant="secondary" type="button" @click="open = false" x-init="$watch('open', v => v && {{ $variant === 'danger' ? 'true' : 'false' }} && $nextTick(() => $el.focus()))">Batal</x-button>
                        <x-button :variant="$variant === 'danger' ? 'danger-solid' : 'primary'" type="submit">{{ $confirm }}</x-button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
