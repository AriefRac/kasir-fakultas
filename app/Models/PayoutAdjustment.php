<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penyesuaian manual beralasan; bertahan saat draf dihitung ulang (FR-PCR-03).
 *
 * @property int $id
 * @property int $supplier_id
 * @property int $amount
 * @property string $reason
 * @property-read Supplier $supplier
 */
class PayoutAdjustment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }

    /**
     * @return BelongsTo<PayoutPeriod, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(PayoutPeriod::class, 'payout_period_id');
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
