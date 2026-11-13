<?php

namespace App\Models;

use App\Enums\OpnameStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Stok opname per showcase (FR-STK-06).
 *
 * @property int $id
 * @property string $code
 * @property int $counted_by
 * @property Role $counter_role
 * @property OpnameStatus $status
 * @property-read Showcase $showcase
 * @property-read User $counter
 */
class StockOpname extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => OpnameStatus::class,
            'counter_role' => Role::class,
            'approved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Showcase, $this>
     */
    public function showcase(): BelongsTo
    {
        return $this->belongsTo(Showcase::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function counter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return HasMany<StockOpnameLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(StockOpnameLine::class);
    }

    /**
     * Opname input Admin disetujui Dosen; input Kasir disetujui Admin.
     */
    public function approverRole(): Role
    {
        return $this->counter_role === Role::Admin ? Role::Dosen : Role::Admin;
    }
}
