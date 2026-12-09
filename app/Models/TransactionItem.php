<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris transaksi dengan snapshot semua komponen harga (PRD 6.4 kriteria penerimaan).
 *
 * @property int $id
 * @property int $transaction_id
 * @property int $placement_id
 * @property int $product_id
 * @property int $supplier_id
 * @property int $showcase_id
 * @property string $product_name
 * @property string $showcase_name
 * @property bool $is_cold
 * @property int $base_selling_price
 * @property int $commission_bp
 * @property int $commission_unit
 * @property int $supplier_net_unit
 * @property int $cold_fee
 * @property int $final_selling_price
 * @property int $qty
 * @property int $subtotal
 * @property-read Transaction $transaction
 * @property-read Supplier $supplier
 * @property-read Placement $placement
 */
class TransactionItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_cold' => 'boolean',
            'base_selling_price' => 'integer',
            'commission_bp' => 'integer',
            'commission_unit' => 'integer',
            'supplier_net_unit' => 'integer',
            'cold_fee' => 'integer',
            'final_selling_price' => 'integer',
            'qty' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Transaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<Placement, $this>
     */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * "Nama · Showcase (dingin)" untuk struk (PRD 5.3).
     */
    public function receiptLabel(): string
    {
        return $this->product_name.' · '.$this->showcase_name.($this->is_cold ? ' (dingin)' : '');
    }
}
