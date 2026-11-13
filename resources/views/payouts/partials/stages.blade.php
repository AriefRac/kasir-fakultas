@use('App\Enums\PayoutPeriodStatus', 'S')
@php
    $order = ['Draf' => [S::Draft], 'Diajukan' => [S::Submitted], 'Disetujui' => [S::Approved, S::PartiallyPaid], 'Selesai' => [S::Completed]];
    $current = $period?->status;
    $reachedIndex = -1;
    $i = 0;
    foreach ($order as $label => $statuses) {
        if ($current && in_array($current, $statuses, true)) { $reachedIndex = $i; }
        $i++;
    }
    $stages = array_merge(['Berjalan'], array_keys($order));
    $activeIndex = $current ? $reachedIndex + 1 : 0;
@endphp
<ol aria-label="Tahap pencairan" class="flex flex-wrap items-center gap-2">
    @foreach ($stages as $index => $label)
        <li class="flex items-center gap-2" @if ($index === $activeIndex) aria-current="step" @endif>
            <span @class(['flex size-7 items-center justify-center rounded-full text-caption font-bold', 'bg-teal text-white' => $index <= $activeIndex, 'bg-line text-ink-3' => $index > $activeIndex])>
                @if ($index < $activeIndex)<x-lucide-check class="size-3.5" aria-hidden="true" />@else{{ $index + 1 }}@endif
            </span>
            <span @class(['text-[14px]', 'font-bold text-teal' => $index === $activeIndex, 'text-ink-2' => $index < $activeIndex, 'text-ink-3' => $index > $activeIndex])>
                {{ $label === 'Disetujui' && $current === S::PartiallyPaid ? 'Dibayar sebagian' : $label }}
            </span>
            @if (! $loop->last)<span class="h-0.5 w-6 rounded bg-line" aria-hidden="true"></span>@endif
        </li>
    @endforeach
</ol>
