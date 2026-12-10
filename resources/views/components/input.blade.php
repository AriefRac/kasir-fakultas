@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'id' => null, 'money' => false])
@php
    $id ??= 'f-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $dotName = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($dotName);
    $current = old($dotName, $value);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error' : ''));
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="form-label">{{ $label }}</label>@endif
    @if ($money)
        <div class="relative" x-data="moneyInput(@js($current))">
            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center font-bold text-ink-2">Rp</span>
            <input type="text" inputmode="numeric" id="{{ $id }}" :value="display" @input="update($event)" autocomplete="off"
                   class="form-control pl-11 font-bold" @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                   {{ $attributes->except(['class', 'name']) }}>
            <input type="hidden" name="{{ $name }}" :value="raw">
        </div>
    @elseif ($type === 'date')
        <x-date-shell :button-id="$id" :invalid="(bool) $error" :described-by="$describedBy ?: null">
            <input type="date" name="{{ $name }}" id="{{ $id }}-native" value="{{ $current }}" x-ref="native" class="select-native" tabindex="-1" aria-hidden="true"
                   {{ $attributes->except('class') }}>
        </x-date-shell>
    @elseif ($type === 'search')
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-[18px] -translate-y-1/2 text-ink-3" />
            <input type="search" name="{{ $name }}" id="{{ $id }}" value="{{ $current }}" autocomplete="off"
                   class="form-control pl-10" @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                   {{ $attributes->except('class') }}>
        </div>
    @else
        <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" value="{{ $type === 'password' ? '' : $current }}"
               class="form-control" @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
               {{ $attributes->except('class') }}>
    @endif
    @if ($hint)<p id="{{ $id }}-hint" class="form-hint">{{ $hint }}</p>@endif
    @if ($error)<p id="{{ $id }}-error" class="form-error">{{ $error }}</p>@endif
</div>
