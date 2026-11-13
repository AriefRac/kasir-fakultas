<?php

namespace App\Models;

use App\Enums\PlacementStatus;
use App\Enums\RecordStatus;
use App\Enums\ShowcaseType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property ShowcaseType $type
 * @property ?string $location
 * @property ?int $capacity
 * @property int $cold_fee
 * @property RecordStatus $status
 */
class Showcase extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => ShowcaseType::class,
            'status' => RecordStatus::class,
            'cold_fee' => 'integer',
            'capacity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ShowcaseOwner, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(ShowcaseOwner::class, 'owner_id');
    }

    /**
     * @return HasMany<Placement, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    /**
     * @return HasMany<Placement, $this>
     */
    public function activePlacements(): HasMany
    {
        return $this->placements()->where('status', PlacementStatus::Active);
    }

    public function isCold(): bool
    {
        return $this->type === ShowcaseType::Fridge;
    }

    /**
     * @param  Builder<Showcase>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', RecordStatus::Active);
    }

    public function icon(): string
    {
        return match ($this->type) {
            ShowcaseType::Fridge => 'snowflake',
            ShowcaseType::Cabinet => 'archive',
            default => 'shelving-unit',
        };
    }
}
