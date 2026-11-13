<?php

namespace App\Models;

use App\Enums\ReconDayStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Rekonsiliasi per tanggal (FR-REK-01, PLAN D10).
 *
 * @property int $id
 * @property Carbon $date
 * @property ?int $merchant_total
 * @property int $system_total
 * @property ReconDayStatus $status
 */
class ReconciliationDay extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'merchant_total' => 'integer',
            'system_total' => 'integer',
            'status' => ReconDayStatus::class,
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function difference(): ?int
    {
        return $this->merchant_total === null ? null : $this->merchant_total - $this->system_total;
    }
}
