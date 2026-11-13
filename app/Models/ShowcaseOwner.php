<?php

namespace App\Models;

use App\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pemilik showcase. Di MVP hanya satu baris: pengelola (PRD 8).
 *
 * @property int $id
 * @property string $name
 */
class ShowcaseOwner extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => RecordStatus::class];
    }

    /**
     * @return HasMany<Showcase, $this>
     */
    public function showcases(): HasMany
    {
        return $this->hasMany(Showcase::class, 'owner_id');
    }

    public static function manager(): self
    {
        return self::query()->firstOrCreate(
            ['category' => 'pengelola'],
            ['type' => 'organization', 'name' => 'Pengelola', 'status' => RecordStatus::Active],
        );
    }
}
