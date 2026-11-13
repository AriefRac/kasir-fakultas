<?php

namespace App\Models;

use App\Enums\ClaimStatus;
use App\Enums\ReconStatus;
use App\Enums\TransactionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Transaksi LUNAS (PRD 6.4). Tidak bisa dihapus; koreksi lewat refund atau TANPA_DANA.
 *
 * @property int $id
 * @property string $number
 * @property int $cashier_id
 * @property int $total
 * @property TransactionStatus $status
 * @property Carbon $paid_at
 * @property ?int $payout_period_id
 * @property bool $served_by_admin
 * @property bool $self_supplied
 * @property-read User $cashier
 */
class Transaction extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => TransactionStatus::class,
            'total' => 'integer',
            'paid_at' => 'datetime',
            'served_by_admin' => 'boolean',
            'self_supplied' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (): void {
            throw new LogicException('Transaksi LUNAS tidak bisa dihapus.');
        });

        static::updating(function (Transaction $transaction): void {
            foreach (['number', 'total', 'cashier_id', 'paid_at', 'pos_checkout_id'] as $column) {
                if ($transaction->isDirty($column)) {
                    throw new LogicException('Transaksi LUNAS tidak bisa diubah.');
                }
            }
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    /**
     * @return HasMany<TransactionItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasOne<Overpayment, $this>
     */
    public function overpayment(): HasOne
    {
        return $this->hasOne(Overpayment::class);
    }

    /**
     * @return HasMany<Refund, $this>
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /**
     * @return HasMany<UnfundedClaim, $this>
     */
    public function unfundedClaims(): HasMany
    {
        return $this->hasMany(UnfundedClaim::class);
    }

    /**
     * @return BelongsTo<PayoutPeriod, $this>
     */
    public function payoutPeriod(): BelongsTo
    {
        return $this->belongsTo(PayoutPeriod::class);
    }

    /**
     * @return BelongsTo<PosCheckout, $this>
     */
    public function checkout(): BelongsTo
    {
        return $this->belongsTo(PosCheckout::class, 'pos_checkout_id');
    }

    public function referenceNumbers(): string
    {
        return $this->payments->pluck('reference_number')->implode(', ');
    }

    /**
     * Status rekonsiliasi gabungan dari semua pembayaran.
     */
    public function reconStatus(): ReconStatus
    {
        $statuses = $this->payments->pluck('recon_status');
        if ($statuses->contains(ReconStatus::NoMutation)) {
            return ReconStatus::NoMutation;
        }
        if ($statuses->contains(ReconStatus::Unreconciled) || $statuses->isEmpty()) {
            return ReconStatus::Unreconciled;
        }

        return ReconStatus::Matched;
    }

    public function approvedUnfundedAmount(): int
    {
        return (int) $this->unfundedClaims->where('status', ClaimStatus::Approved)->sum('amount');
    }

    /**
     * Transaksi siap dicairkan: semua pembayaran cocok, atau yang tidak cocok sudah
     * ditutup klaim TANPA_DANA yang disetujui (FR-REK-05, FR-REK-07).
     */
    public function isSettled(): bool
    {
        $payments = $this->payments;
        if ($payments->isEmpty() || $payments->contains('recon_status', ReconStatus::Unreconciled)) {
            return false;
        }
        if ($payments->contains('recon_status', ReconStatus::NoMutation)) {
            return $this->approvedUnfundedAmount() > 0;
        }

        return true;
    }

    /**
     * @param  Builder<Transaction>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isKasir()) {
            $query->where('cashier_id', $user->id);
        }
    }
}
