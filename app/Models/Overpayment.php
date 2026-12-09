<?php

namespace App\Models;

use App\Enums\OverpaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kelebihan bayar dari tombol Nominal Kelebihan: utang ke pembeli, di luar invarian (D3).
 *
 * @property int $id
 * @property int $received_amount
 * @property int $excess_amount
 * @property OverpaymentStatus $status
 * @property-read Transaction $transaction
 */
class Overpayment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'received_amount' => 'integer',
            'excess_amount' => 'integer',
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
