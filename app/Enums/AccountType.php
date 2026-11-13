<?php

namespace App\Enums;

enum AccountType: string
{
    use EnumHelpers;

    case Operational = 'operational';
    case Portal = 'portal';

    public function label(): string
    {
        return match ($this) {
            self::Operational => 'Operasional',
            self::Portal => 'Portal',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Operational => 'neutral',
            self::Portal => 'neutral',
        };
    }
}
