<?php

namespace App\Models;

use App\Enums\RecordStatus;
use App\Enums\SupplierType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property SupplierType $type
 * @property ?string $identity_number
 * @property ?string $phone
 * @property ?string $email
 * @property RecordStatus $status
 * @property-read ?SupplierBankAccount $bankAccount
 */
class Supplier extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => SupplierType::class,
            'status' => RecordStatus::class,
        ];
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return HasMany<SupplierBankAccount, $this>
     */
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(SupplierBankAccount::class)->latest('valid_from');
    }

    /**
     * Rekening yang sedang berlaku (valid_to kosong), untuk FR-PCR-12.
     *
     * @return HasOne<SupplierBankAccount, $this>
     */
    public function bankAccount(): HasOne
    {
        return $this->hasOne(SupplierBankAccount::class)->whereNull('valid_to')->latestOfMany('valid_from');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
