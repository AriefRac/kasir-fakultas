<?php

namespace App\Models;

use App\Enums\PayoutPeriodStatus;
use App\Enums\RecipientType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Periode pencairan Jumat (FR-PCR-01..07).
 *
 * @property int $id
 * @property string $code
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property Carbon $pay_date
 * @property PayoutPeriodStatus $status
 * @property ?array<string, int|bool> $summary
 * @property ?Carbon $approved_at
 * @property ?Carbon $submitted_at
 * @property bool $has_conflict
 */
class PayoutPeriod extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'pay_date' => 'date',
            'status' => PayoutPeriodStatus::class,
            'summary' => 'array',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'recalculated_at' => 'datetime',
            'has_conflict' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Payout, $this>
     */
    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    /**
     * @return HasMany<Payout, $this>
     */
    public function supplierPayouts(): HasMany
    {
        return $this->payouts()->where('recipient_type', RecipientType::Supplier);
    }

    /**
     * @return HasOne<Payout, $this>
     */
    public function managerPayout(): HasOne
    {
        return $this->hasOne(Payout::class)->where('recipient_type', RecipientType::Manager);
    }

    /**
     * @return HasMany<PayoutAdjustment, $this>
     */
    public function adjustments(): HasMany
    {
        return $this->hasMany(PayoutAdjustment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isDraft(): bool
    {
        return $this->status === PayoutPeriodStatus::Draft;
    }

    /**
     * Angka terkunci setelah disetujui (FR-PCR-05).
     */
    public function isLocked(): bool
    {
        return in_array($this->status, [
            PayoutPeriodStatus::Approved,
            PayoutPeriodStatus::PartiallyPaid,
            PayoutPeriodStatus::Completed,
        ], true);
    }
}
