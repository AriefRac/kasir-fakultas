<?php

namespace App\Models;

use App\Enums\PayoutStatus;
use App\Enums\RecipientType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Baris pencairan per penerima. Kolom nominal terkunci setelah periode disetujui.
 *
 * @property int $id
 * @property int $payout_period_id
 * @property RecipientType $recipient_type
 * @property ?int $supplier_id
 * @property int $gross
 * @property int $deductions
 * @property int $adjustments
 * @property int $carried_in
 * @property int $net
 * @property int $payable
 * @property int $carried_out
 * @property ?string $bank_name
 * @property ?string $account_number
 * @property ?string $account_holder
 * @property bool $bank_changed
 * @property int $transfer_fee
 * @property PayoutStatus $status
 * @property-read PayoutPeriod $period
 * @property-read ?Supplier $supplier
 */
class Payout extends Model
{
    /** @var list<string> */
    public const LOCKED_COLUMNS = ['gross', 'deductions', 'adjustments', 'carried_in', 'net', 'payable', 'carried_out', 'supplier_id', 'recipient_type'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'recipient_type' => RecipientType::class,
            'status' => PayoutStatus::class,
            'gross' => 'integer',
            'deductions' => 'integer',
            'adjustments' => 'integer',
            'carried_in' => 'integer',
            'net' => 'integer',
            'payable' => 'integer',
            'carried_out' => 'integer',
            'transfer_fee' => 'integer',
            'bank_changed' => 'boolean',
            'paid_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Payout $payout): void {
            if (! $payout->period->isLocked()) {
                return;
            }
            foreach (self::LOCKED_COLUMNS as $column) {
                if ($payout->isDirty($column)) {
                    throw new LogicException('Pencairan yang sudah disetujui tidak bisa diubah.');
                }
            }
        });

        static::deleting(function (Payout $payout): void {
            if ($payout->period->isLocked()) {
                throw new LogicException('Pencairan yang sudah disetujui tidak bisa dihapus.');
            }
        });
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
     * @return HasMany<PayoutLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(PayoutLine::class);
    }

    /**
     * @return HasMany<BankAccountCorrection, $this>
     */
    public function corrections(): HasMany
    {
        return $this->hasMany(BankAccountCorrection::class);
    }

    public function recipientName(): string
    {
        return $this->recipient_type === RecipientType::Manager ? 'Pengelola' : ($this->supplier->name ?? '-');
    }
}
