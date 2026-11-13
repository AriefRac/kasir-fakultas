<?php

namespace App\Enums;

enum ClaimStatus: string
{
    use EnumHelpers;

    case Proposed = 'proposed';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Proposed => 'Diusulkan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Proposed => 'warning',
            self::Approved => 'danger',
            self::Rejected => 'neutral',
        };
    }
}
