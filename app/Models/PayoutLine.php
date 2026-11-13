<?php

namespace App\Models;

use App\Enums\PayoutLineSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Rincian payout yang dapat ditelusuri ke baris asalnya (NFR-04).
 *
 * @property int $id
 * @property PayoutLineSource $source
 * @property int $amount
 * @property string $description
 */
class PayoutLine extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'source' => PayoutLineSource::class,
            'amount' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Payout, $this>
     */
    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
