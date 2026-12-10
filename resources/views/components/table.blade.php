{{-- Tabel dalam kartu putih. Header abu muda (.th), baris hover. Di HP bisa digulir horizontal dengan kolom pertama terkunci. --}}
@props(['caption' => null])
<div {{ $attributes->merge(['class' => 'relative overflow-x-auto rounded-card bg-surface shadow-soft']) }}>
    <table class="w-full border-collapse text-left [&_tbody_tr]:transition-colors [&_tbody_tr:hover]:bg-page/60 [&_tbody_tr:last-child>td]:border-b-0 max-md:[&_tr>*:first-child]:sticky max-md:[&_tr>*:first-child]:left-0 max-md:[&_tr>*:first-child]:z-[1] max-md:[&_tr>td:first-child]:bg-surface max-md:[&_tr>*:first-child]:shadow-[1px_0_0_var(--color-line)]">
        @if ($caption)<caption class="sr-only">{{ $caption }}</caption>@endif
        {{ $slot }}
    </table>
</div>
