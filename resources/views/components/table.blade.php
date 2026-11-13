@props(['caption' => null])
<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-card border border-line bg-surface']) }}>
    <table class="w-full border-collapse text-left">
        @if ($caption)<caption class="sr-only">{{ $caption }}</caption>@endif
        {{ $slot }}
    </table>
</div>
