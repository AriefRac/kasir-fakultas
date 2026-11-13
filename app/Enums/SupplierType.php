<?php

namespace App\Enums;

enum SupplierType: string
{
    use EnumHelpers;

    case Civitas = 'civitas';
    case External = 'external';

    public function label(): string
    {
        return match ($this) {
            self::Civitas => 'Civitas',
            self::External => 'Eksternal',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Civitas => 'neutral',
            self::External => 'neutral',
        };
    }
}
