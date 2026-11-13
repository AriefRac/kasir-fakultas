<?php

namespace App\Enums;

enum PayoutLineSource: string
{
    use EnumHelpers;

    case PurchasePrice = 'purchase_price';
    case Markup = 'markup';
    case ColdFee = 'cold_fee';
    case Refund = 'refund';
    case Unfunded = 'unfunded';
    case StockLoss = 'stock_loss';
    case Adjustment = 'adjustment';
    case Carry = 'carry';
    case Mdr = 'mdr';

    public function label(): string
    {
        return match ($this) {
            self::PurchasePrice => 'Harga beli',
            self::Markup => 'Markup',
            self::ColdFee => 'Biaya showcase',
            self::Refund => 'Refund',
            self::Unfunded => 'Tanpa dana',
            self::StockLoss => 'Kehilangan stok',
            self::Adjustment => 'Penyesuaian',
            self::Carry => 'Saldo terbawa',
            self::Mdr => 'MDR',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::PurchasePrice => 'neutral',
            self::Markup => 'neutral',
            self::ColdFee => 'neutral',
            self::Refund => 'neutral',
            self::Unfunded => 'neutral',
            self::StockLoss => 'neutral',
            self::Adjustment => 'neutral',
            self::Carry => 'neutral',
            self::Mdr => 'neutral',
        };
    }
}
