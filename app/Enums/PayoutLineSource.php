<?php

namespace App\Enums;

/**
 * Sumber baris rincian pencairan (design §7.4, PRD v2.0).
 */
enum PayoutLineSource: string
{
    use EnumHelpers;

    case BaseSales = 'base_sales';
    case Commission = 'commission';
    case ColdFee = 'cold_fee';
    case Unfunded = 'unfunded';
    case StockLoss = 'stock_loss';
    case Adjustment = 'adjustment';
    case Mdr = 'mdr';

    public function label(): string
    {
        return match ($this) {
            self::BaseSales => 'Penjualan dasar',
            self::Commission => 'Komisi',
            self::ColdFee => 'Biaya dingin',
            self::Unfunded => 'Tanpa dana',
            self::StockLoss => 'Kehilangan stok',
            self::Adjustment => 'Penyesuaian',
            self::Mdr => 'MDR',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return 'neutral';
    }
}
