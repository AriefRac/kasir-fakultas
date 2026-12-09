<?php

namespace App\Services;

use App\Enums\CheckoutStatus;
use App\Enums\OverpaymentStatus;
use App\Enums\PlacementStatus;
use App\Enums\ReconStatus;
use App\Enums\RecordStatus;
use App\Enums\StockMovementType;
use App\Enums\TransactionStatus;
use App\Exceptions\ConflictException;
use App\Models\Payment;
use App\Models\Placement;
use App\Models\PosCheckout;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur POS: Bayar mengunci harga (pos_checkouts), konfirmasi menyimpan transaksi LUNAS,
 * batalkan setelah Bayar wajib beralasan (FR-POS-01..08, PLAN D2, D3, D11).
 */
class CheckoutService
{
    public function __construct(
        private Settings $settings,
        private PriceCalculator $prices,
        private StockService $stock,
        private AuditLogger $audit,
    ) {}

    public function openCheckoutFor(User $user): ?PosCheckout
    {
        return PosCheckout::query()->where('user_id', $user->id)->where('status', CheckoutStatus::Open)->first();
    }

    /**
     * Kasir menekan Bayar. Harga dan total dihitung server; nilai dari browser diabaikan.
     *
     * @param  list<array<string, mixed>>  $items  [{placement_id, qty}]
     */
    public function open(User $user, array $items): PosCheckout
    {
        if ($this->openCheckoutFor($user) !== null) {
            throw new ConflictException('Masih ada transaksi berjalan. Selesaikan atau batalkan dulu.');
        }

        $quantities = $this->mergeQuantities($items);
        if ($quantities === []) {
            throw ValidationException::withMessages(['items' => 'Keranjang masih kosong.']);
        }

        $placements = Placement::query()
            ->with(['product.supplier', 'showcase'])
            ->whereIn('id', array_keys($quantities))
            ->get()
            ->keyBy('id');

        $allowNegative = $this->settings->bool('allow_negative_stock');
        $commissionBp = $this->settings->commissionBp();
        $lines = [];
        $total = 0;

        foreach ($quantities as $placementId => $qty) {
            /** @var Placement|null $placement */
            $placement = $placements->get($placementId);
            if ($placement === null || $placement->status !== PlacementStatus::Active
                || $placement->product->status !== RecordStatus::Active
                || $placement->showcase->status !== RecordStatus::Active) {
                throw ValidationException::withMessages(['items' => 'Ada barang yang sudah tidak dijual. Muat ulang halaman kasir.']);
            }
            if (! $allowNegative && $qty > $placement->stock) {
                throw ValidationException::withMessages([
                    'items' => "Stok {$placement->label()} tinggal {$placement->stock}, tidak cukup untuk {$qty}.",
                ]);
            }

            $price = $this->prices->forPlacement($placement, $commissionBp);
            $subtotal = $price['final_selling_price'] * $qty;
            $total += $subtotal;
            $lines[] = [
                'placement_id' => $placement->id,
                'product_id' => $placement->product_id,
                'supplier_id' => $placement->product->supplier_id,
                'supplier_identity' => $placement->product->supplier->identity_number,
                'showcase_id' => $placement->showcase_id,
                'owner_id' => $placement->showcase->owner_id,
                'product_name' => $placement->product->name,
                'showcase_name' => $placement->showcase->name,
                'is_cold' => $placement->isCold(),
                'qty' => $qty,
                ...$price,
                'subtotal' => $subtotal,
            ];
        }

        try {
            return PosCheckout::query()->create([
                'user_id' => $user->id,
                'items' => $lines,
                'total' => $total,
                'status' => CheckoutStatus::Open,
                'locked_at' => now(),
            ]);
        } catch (QueryException) {
            throw new ConflictException('Masih ada transaksi berjalan. Selesaikan atau batalkan dulu.');
        }
    }

    /**
     * Cari no. referensi yang sudah dipakai dalam N hari terakhir (PLAN D11).
     *
     * @param  list<string>  $references
     * @return list<string>
     */
    public function duplicateReferences(array $references): array
    {
        $references = array_map('trim', $references);
        $duplicates = array_keys(array_filter(array_count_values($references), fn (int $count): bool => $count > 1));

        $days = $this->settings->int('reference_unique_days');
        $used = Payment::query()
            ->whereIn('reference_number', $references)
            ->where('confirmed_at', '>=', now()->subDays($days))
            ->pluck('reference_number')
            ->all();

        return array_values(array_unique(array_merge($duplicates, $used)));
    }

    /**
     * Kasir menekan "Pembayaran diterima" (FR-POS-05, FR-POS-08).
     *
     * @param  list<array<string, mixed>>  $payments  [{amount, reference_number}]
     */
    public function confirm(PosCheckout $checkout, User $user, array $payments, ?User $duplicateApprover = null): Transaction
    {
        $this->assertOwnOpen($checkout, $user);

        $digits = $this->settings->int('reference_digits');
        $clean = [];
        foreach ($payments as $index => $payment) {
            $reference = trim((string) ($payment['reference_number'] ?? ''));
            $amount = (int) ($payment['amount'] ?? 0);
            if ($amount < 1) {
                throw ValidationException::withMessages(["payments.$index.amount" => 'Nominal pembayaran harus lebih dari Rp0.']);
            }
            if (preg_match('/^\d{'.$digits.'}$/', $reference) !== 1) {
                throw ValidationException::withMessages(["payments.$index.reference_number" => "No. referensi harus {$digits} digit angka."]);
            }
            $clean[] = ['amount' => $amount, 'reference_number' => $reference];
        }
        if ($clean === []) {
            throw ValidationException::withMessages(['payments' => 'Isi minimal satu pembayaran.']);
        }

        $paid = array_sum(array_column($clean, 'amount'));
        if ($paid < $checkout->total) {
            throw ValidationException::withMessages([
                'payments' => 'Pembayaran kurang '.rupiah($checkout->total - $paid).'. Tambahkan pembayaran kedua untuk sisanya.',
            ]);
        }

        $duplicates = $this->duplicateReferences(array_column($clean, 'reference_number'));
        if ($duplicates !== [] && $duplicateApprover === null) {
            throw ValidationException::withMessages([
                'duplicate_reference' => 'No. referensi '.implode(', ', $duplicates).' sudah pernah dipakai. Minta Admin mengizinkan jika memang benar.',
            ]);
        }

        $approver = $duplicates === [] ? null : $duplicateApprover;

        return DB::transaction(function () use ($checkout, $user, $clean, $paid, $duplicates, $approver): Transaction {
            $locked = PosCheckout::query()->lockForUpdate()->findOrFail($checkout->id);
            if ($locked->status !== CheckoutStatus::Open) {
                throw new ConflictException('Transaksi ini sudah tidak berjalan.');
            }

            $now = now();
            $selfSupplied = collect($locked->items)->contains(
                fn (array $item): bool => $user->isSameIdentityAs($item['supplier_identity'] ?? null)
            );

            $transaction = Transaction::query()->create([
                'number' => $this->nextNumber(),
                'pos_checkout_id' => $locked->id,
                'cashier_id' => $user->id,
                'total' => $locked->total,
                'status' => TransactionStatus::Paid,
                'paid_at' => $now,
                'served_by_admin' => $user->isAdmin(),
                'self_supplied' => $selfSupplied,
            ]);

            foreach ($locked->items as $item) {
                $transaction->items()->create([
                    'placement_id' => $item['placement_id'],
                    'product_id' => $item['product_id'],
                    'supplier_id' => $item['supplier_id'],
                    'showcase_id' => $item['showcase_id'],
                    'owner_id' => $item['owner_id'],
                    'product_name' => $item['product_name'],
                    'showcase_name' => $item['showcase_name'],
                    'is_cold' => $item['is_cold'],
                    // Kolom transaction_items masih bernama lama sampai task 4 (snapshot komisi):
                    // purchase_price = hak supplier per unit, markup_* = komisi, selling_price = harga akhir.
                    'purchase_price' => $item['supplier_net_unit'],
                    'markup_bp' => $item['commission_bp'],
                    'markup_unit' => $item['commission_unit'],
                    'cold_fee' => $item['cold_fee'],
                    'selling_price' => $item['final_selling_price'],
                    'qty' => $item['qty'],
                    'subtotal' => $item['subtotal'],
                ]);

                $this->stock->apply(
                    Placement::query()->findOrFail($item['placement_id']),
                    StockMovementType::Sale,
                    -$item['qty'],
                    $user,
                    reference: $transaction,
                );
            }

            foreach ($clean as $payment) {
                $isDuplicate = in_array($payment['reference_number'], $duplicates, true);
                $transaction->payments()->create([
                    'amount' => $payment['amount'],
                    'reference_number' => $payment['reference_number'],
                    'confirmed_by' => $user->id,
                    'confirmed_at' => $now,
                    'duplicate_approved_by' => $isDuplicate ? $approver->id : null,
                    'recon_status' => ReconStatus::Unreconciled,
                ]);
            }

            if ($paid > $locked->total) {
                $transaction->overpayment()->create([
                    'amount' => $paid - $locked->total,
                    'status' => OverpaymentStatus::Open,
                ]);
            }

            $locked->fill([
                'status' => CheckoutStatus::Confirmed,
                'reference_number' => $clean[0]['reference_number'],
                'closed_at' => $now,
            ])->save();

            $this->audit->log('payment.confirmed', $transaction, null, [
                'number' => $transaction->number,
                'total' => $transaction->total,
                'payments' => $clean,
                'overpayment' => max(0, $paid - $locked->total),
            ], $user);

            if ($approver !== null) {
                $this->audit->log('payment.duplicate_approved', $transaction, null, [
                    'number' => $transaction->number,
                    'references' => $duplicates,
                    'cashier' => $user->username,
                ], $approver);
            }

            return $transaction;
        });
    }

    /**
     * Batalkan setelah Bayar: alasan wajib, dicatat lengkap di audit log (FR-POS-06).
     */
    public function cancel(PosCheckout $checkout, User $user, string $reason, ?string $reference = null): void
    {
        $this->assertOwnOpen($checkout, $user);
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }

        DB::transaction(function () use ($checkout, $user, $reason, $reference): void {
            $checkout->fill([
                'status' => CheckoutStatus::Cancelled,
                'cancel_reason' => $reason,
                'reference_number' => $reference ?: null,
                'closed_at' => now(),
            ])->save();

            $this->audit->log('pos.cancelled', $checkout, null, [
                'cashier' => $user->username,
                'cashier_name' => $user->name,
                'items' => $checkout->publicItems(),
                'total' => $checkout->total,
                'reference_number' => $reference ?: null,
                'reason' => $reason,
                'locked_at' => $checkout->locked_at?->format('Y-m-d H:i:s'),
            ], $user);
        });
    }

    /**
     * Nomor TRX-YYYYMMDD-NNNN berurutan tanpa celah: baris daily_sequences dikunci.
     */
    private function nextNumber(): string
    {
        $date = now()->toDateString();
        DB::table('daily_sequences')->insertOrIgnore(['date' => $date, 'last_number' => 0]);
        $row = DB::table('daily_sequences')->where('date', $date)->lockForUpdate()->first();
        $next = ((int) $row->last_number) + 1;
        DB::table('daily_sequences')->where('date', $date)->update(['last_number' => $next]);

        return 'TRX-'.now()->format('Ymd').'-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function assertOwnOpen(PosCheckout $checkout, User $user): void
    {
        if ($checkout->user_id !== $user->id) {
            abort(403, 'Transaksi ini milik kasir lain.');
        }
        if ($checkout->status !== CheckoutStatus::Open) {
            throw new ConflictException('Transaksi ini sudah tidak berjalan.');
        }
    }

    /**
     * @param  list<array<string, mixed>>  $items  [{placement_id, qty}]
     * @return array<int, int>
     */
    private function mergeQuantities(array $items): array
    {
        /** @var Collection<int, int> $merged */
        $merged = collect($items)
            ->filter(fn (array $item): bool => (int) ($item['qty'] ?? 0) > 0)
            ->groupBy(fn (array $item): int => (int) $item['placement_id'])
            ->map(fn (Collection $group): int => (int) $group->sum(fn (array $i): int => (int) $i['qty']));

        return $merged->all();
    }
}
