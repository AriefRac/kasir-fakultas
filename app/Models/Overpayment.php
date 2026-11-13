<?php

namespace App\Models;

use App\Enums\OverpaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kelebihan bayar: utang ke pembeli, di luar invarian (PLAN D3).
 *
 * @property int $id
 * @property int $amount
 * @property OverpaymentStatus $status
 * @property-read Transaction $transaction
 */
class Overpayment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'status' => OverpaymentStatus::class,
            'returned_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Transaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
