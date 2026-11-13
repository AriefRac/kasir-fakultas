<?php

namespace App\Models;

use App\Enums\MutationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mutasi merchant QRIS, hasil input manual Admin (FR-REK-04, FR-REK-08).
 *
 * @property int $id
 * @property int $amount
 * @property ?string $reference_number
 * @property MutationStatus $status
 * @property ?int $payment_id
 */
class BankMutation extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'occurred_at' => 'datetime',
            'amount' => 'integer',
            'raw_data' => 'array',
            'status' => MutationStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<AuditLog, $this>
     */
    public function auditLog(): BelongsTo
    {
        return $this->belongsTo(AuditLog::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
