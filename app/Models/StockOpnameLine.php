<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $system_qty
 * @property int $counted_qty
 * @property int $difference
 * @property int $purchase_price_snapshot
 * @property ?int $payout_period_id
 * @property-read Placement $placement
 * @property-read StockOpname $opname
 */
class StockOpnameLine extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'system_qty' => 'integer',
            'counted_qty' => 'integer',
            'difference' => 'integer',
            'purchase_price_snapshot' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<StockOpname, $this>
     */
    public function opname(): BelongsTo
    {
        return $this->belongsTo(StockOpname::class, 'stock_opname_id');
    }

    /**
     * @return BelongsTo<Placement, $this>
     */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }
}
