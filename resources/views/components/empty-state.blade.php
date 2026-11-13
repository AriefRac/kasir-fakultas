{{-- Alias dari x-empty. --}}
@props(['icon' => 'inbox', 'title' => 'Belum ada data'])
<x-empty :icon="$icon" :title="$title" {{ $attributes }}>{{ $slot }}</x-empty>
