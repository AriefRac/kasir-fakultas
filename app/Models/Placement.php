<?php

namespace App\Models;

use App\Enums\PlacementStatus;
use App\Services\PriceCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Penempatan: satu produk di satu showcase (PRD glosarium, FR-MD-05).
 *
 * @property int $id
 * @property int $product_id
 * @property int $showcase_id
 * @property ?int $cold_fee_override
 * @property int $stock
 * @property PlacementStatus $status
 * @property-read Product $product
 * @property-read Showcase $showcase
 */
class Placement extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'active_flag'];

    protected function casts(): array
    {
        return [
            'status' => PlacementStatus::class,
            'stock' => 'integer',
            'cold_fee_override' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Showcase, $this>
     */
    public function showcase(): BelongsTo
    {
        return $this->belongsTo(Showcase::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Biaya showcase efektif: override per penempatan, atau ikut showcase (PLAN D15).
     */
    public function coldFee(): int
    {
        return $this->cold_fee_override ?? (int) $this->showcase->cold_fee;
    }

    public function isCold(): bool
    {
        return $this->showcase->isCold();
    }

    /**
     * @return array{purchase_price:int, markup_bp:int, markup_unit:int, cold_fee:int, selling_price:int}
     */
    public function pricing(?int $markupBp = null): array
    {
        return app(PriceCalculator::class)->forPlacement($this, $markupBp);
    }

    public function sellingPrice(): int
    {
        return $this->pricing()['selling_price'];
    }

    /**
     * "Nama · Showcase" (PRD 5.3).
     */
    public function label(): string
    {
        return $this->product->name.' · '.$this->showcase->name;
    }

    /**
     * @param  Builder<Placement>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', PlacementStatus::Active);
    }
}
