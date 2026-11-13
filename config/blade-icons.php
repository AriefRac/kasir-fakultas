<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Komponen Blade
    |--------------------------------------------------------------------------
    |
    | Komponen generik `<x-icon>` milik blade-icons dimatikan (default => null)
    | karena aplikasi punya komponen anonim resources/views/components/icon.blade.php.
    | Komponen per ikon (`<x-lucide-*>`) tetap aktif.
    |
    */

    'components' => [
        'disabled' => false,
        'default' => null,
    ],

];
