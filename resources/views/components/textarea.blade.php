@props(['name', 'label' => null, 'value' => null, 'hint' => null, 'id' => null, 'rows' => 3])
@php
    $id ??= 'f-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $error = $errors->first($name);
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="form-label">{{ $label }}</label>@endif
    <textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $rows }}" class="form-control" @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif {{ $attributes->except('class') }}>{{ old($name, $value) }}</textarea>
    @if ($hint)<p class="form-hint">{{ $hint }}</p>@endif
    @if ($error)<p id="{{ $id }}-error" class="form-error">{{ $error }}</p>@endif
</div>
