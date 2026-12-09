<?php

namespace App\Models;

use App\Enums\CheckoutStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Transaksi berjalan yang harganya dikunci saat kasir menekan Bayar (PLAN D2).
 *
 * @property string $id
 * @property int $user_id
 * @property list<array<string, mixed>> $items harga terkunci per baris: placement, produk, supplier, showcase, pemilik, komponen harga, qty, subtotal
 * @property ?Carbon $locked_at
 * @property int $total
 * @property CheckoutStatus $status
 */
class PosCheckout extends Model
{
    use HasUuids;

    protected $guarded = ['id', 'open_flag'];

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'total' => 'integer',
            'status' => CheckoutStatus::class,
            'locked_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasOne<Transaction, $this>
     */
    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class);
    }

    /**
     * Isi keranjang tanpa komponen biaya, untuk dikirim ke browser kasir.
     *
     * @return list<array<string, mixed>>
     */
    public function publicItems(): array
    {
        return array_map(fn (array $item): array => [
            'placement_id' => $item['placement_id'],
            'product_name' => $item['product_name'],
            'showcase_name' => $item['showcase_name'],
            'is_cold' => $item['is_cold'],
            'qty' => $item['qty'],
            'selling_price' => $item['final_selling_price'],
            'subtotal' => $item['subtotal'],
        ], $this->items);
    }
}
