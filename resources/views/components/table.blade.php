{{-- Tabel dalam kartu putih. Header abu muda (.th), baris hover. Selalu bisa digulir horizontal di HP. --}}
@props(['caption' => null])
<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-card bg-surface shadow-soft']) }}>
    <table class="w-full border-collapse text-left [&_tbody_tr]:transition-colors [&_tbody_tr:hover]:bg-page/60 [&_tbody_tr:last-child>td]:border-b-0">
        @if ($caption)<caption class="sr-only">{{ $caption }}</caption>@endif
        {{ $slot }}
    </table>
</div>
