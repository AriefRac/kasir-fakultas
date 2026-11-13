<?php

namespace App\Models;

use App\Enums\ReconStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $transaction_id
 * @property int $amount
 * @property string $reference_number
 * @property ReconStatus $recon_status
 * @property Carbon $confirmed_at
 * @property-read Transaction $transaction
 * @property-read ?BankMutation $mutation
 */
class Payment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'confirmed_at' => 'datetime',
            'reconciled_at' => 'datetime',
            'recon_status' => ReconStatus::class,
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
     * @return BelongsTo<User, $this>
     */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function duplicateApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'duplicate_approved_by');
    }

    /**
     * @return HasOne<BankMutation, $this>
     */
    public function mutation(): HasOne
    {
        return $this->hasOne(BankMutation::class);
    }
}
