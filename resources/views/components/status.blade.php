@props(['value'])
@if ($value)
    <x-chip :tone="$value->tone()" {{ $attributes }}>{{ $value->label() }}</x-chip>
@endif
