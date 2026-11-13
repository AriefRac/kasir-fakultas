{{-- Pesan galat validasi untuk satu field. name memakai notasi titik atau kurung siku. --}}
@props(['name', 'id' => null])
@php $message = $errors->first(str_replace(['[', ']'], ['.', ''], $name)); @endphp
@if ($message)
    <p @if ($id) id="{{ $id }}" @endif {{ $attributes->merge(['class' => 'form-error']) }}>{{ $message }}</p>
@endif
