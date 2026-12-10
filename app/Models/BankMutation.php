<?php

namespace App\Models;

use App\Enums\MutationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Mutasi merchant QRIS: hasil impor CSV GoPay Merchant (`source = csv`) atau input manual Admin
 * (`source = manual`) (FR-REK-02, FR-REK-04, FR-REK-08).
 *
 * @property int $id
 * @property ?int $recon_import_id
 * @property string $source
 * @property ?string $row_hash
 * @property Carbon $date
 * @property ?Carbon $occurred_at
 * @property int $amount
 * @property ?int $mdr_fee
 * @property ?string $merchant_ref
 * @property array<string, string>|null $raw_data
 * @property MutationStatus $status
 * @property ?int $payment_id
 */
class BankMutation extends Model
{
    public const SOURCE_CSV = 'csv';

    public const SOURCE_MANUAL = 'manual';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'occurred_at' => 'datetime',
            'amount' => 'integer',
            'mdr_fee' => 'integer',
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
     * @return BelongsTo<ReconImport, $this>
     */
    public function reconImport(): BelongsTo
    {
        return $this->belongsTo(ReconImport::class);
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
