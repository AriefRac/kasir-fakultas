<?php

namespace App\Enums;

enum ShowcaseType: string
{
    use EnumHelpers;

    case GeneralShelf = 'general_shelf';
    case Fridge = 'fridge';
    case Cabinet = 'cabinet';

    public function label(): string
    {
        return match ($this) {
            self::GeneralShelf => 'Rak Umum',
            self::Fridge => 'Kulkas',
            self::Cabinet => 'Lemari',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::GeneralShelf => 'neutral',
            self::Fridge => 'info',
            self::Cabinet => 'neutral',
        };
    }
}
