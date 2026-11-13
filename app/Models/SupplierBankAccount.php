<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $bank_name
 * @property string $account_number
 * @property string $account_holder
 */
class SupplierBankAccount extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'valid_from' => 'datetime',
            'valid_to' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function masked(): string
    {
        return mask_account($this->account_number, $this->bank_name);
    }
}
