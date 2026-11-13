{{-- Badge status/label. Alias dari x-chip agar satu sumber gaya. tone: success | warning | danger | neutral | info | primary | soft | teal --}}
@props(['tone' => 'neutral', 'icon' => null])
<x-chip :tone="$tone" :icon="$icon" {{ $attributes }}>{{ $slot }}</x-chip>
