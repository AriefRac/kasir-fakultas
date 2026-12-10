@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'hint' => null, 'id' => null])
@php
    $id ??= 'f-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $dotName = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($dotName);
    $current = (string) old($dotName, $value instanceof \BackedEnum ? $value->value : $value);
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="form-label">{{ $label }}</label>@endif
    <x-select-shell :button-id="$id" :invalid="(bool) $error" :described-by="$error ? $id.'-error' : null">
        <select name="{{ $name }}" id="{{ $id }}-native" x-ref="native" class="select-native" tabindex="-1" aria-hidden="true" {{ $attributes->except('class') }}>
            @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected($current === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-select-shell>
    @if ($hint)<p class="form-hint">{{ $hint }}</p>@endif
    @if ($error)<p id="{{ $id }}-error" class="form-error">{{ $error }}</p>@endif
</div>
