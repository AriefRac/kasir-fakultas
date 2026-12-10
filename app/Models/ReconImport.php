<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu unggahan CSV GoPay Merchant beserta ringkasannya (FR-REK-02, design §7.3).
 *
 * @property int $id
 * @property string $original_name
 * @property string $file_path
 * @property array<string, string> $mapping
 * @property ?Carbon $date_from
 * @property ?Carbon $date_to
 * @property int $rows_total
 * @property int $rows_new
 * @property int $rows_duplicate
 * @property int $rows_skipped
 * @property list<array{line: int, reason: string}>|null $skip_reasons
 * @property int $matched_count
 * @property int $review_count
 * @property int $unidentified_count
 * @property int $imported_by
 */
class ReconImport extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'mapping' => 'array',
            'date_from' => 'date',
            'date_to' => 'date',
            'rows_total' => 'integer',
            'rows_new' => 'integer',
            'rows_duplicate' => 'integer',
            'rows_skipped' => 'integer',
            'skip_reasons' => 'array',
            'matched_count' => 'integer',
            'review_count' => 'integer',
            'unidentified_count' => 'integer',
        ];
    }

    /**
     * @return HasMany<BankMutation, $this>
     */
    public function mutations(): HasMany
    {
        return $this->hasMany(BankMutation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }
}
