<?php

namespace App\Enums;

enum ReconStatus: string
{
    use EnumHelpers;

    case Unreconciled = 'unreconciled';
    case NeedsReview = 'needs_review';
    case Matched = 'matched';
    case NoMutation = 'no_mutation';

    public function label(): string
    {
        return match ($this) {
            self::Unreconciled => 'Belum dicek',
            self::NeedsReview => 'Perlu tinjauan',
            self::Matched => 'Cocok',
            self::NoMutation => 'Transaksi tanpa mutasi',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Unreconciled => 'warning',
            self::NeedsReview => 'warning',
            self::Matched => 'success',
            self::NoMutation => 'danger',
        };
    }
}
