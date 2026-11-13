<?php

namespace App\Enums;

enum PayoutPeriodStatus: string
{
    use EnumHelpers;

    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case PartiallyPaid = 'partially_paid';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Diajukan',
            self::Approved => 'Disetujui',
            self::PartiallyPaid => 'Dibayar sebagian',
            self::Completed => 'Selesai',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Submitted => 'warning',
            self::Approved => 'success',
            self::PartiallyPaid => 'warning',
            self::Completed => 'success',
        };
    }
}
