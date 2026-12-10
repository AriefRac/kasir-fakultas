<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\MutationStatus;
use App\Enums\ReconDayStatus;
use App\Enums\ReconStatus;
use App\Enums\TransactionStatus;
use App\Models\AuditLog;
use App\Models\BankMutation;
use App\Models\Payment;
use App\Models\ReconciliationDay;
use App\Models\Transaction;
use App\Models\UnfundedClaim;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rekonsiliasi QRIS harian (FR-REK-01, 04–08).
 *
 * Mutasi GoPay masuk lewat impor CSV lalu dicocokkan otomatis (autoMatch); sisanya ditinjau
 * manual. Hari bisa ditutup jika tidak ada pembayaran belum dicek/perlu tinjauan dan tidak ada
 * mutasi perlu tinjauan. Total merchant opsional, selisihnya hanya ditampilkan.
 */
class ReconciliationService
{
    public function __construct(private AuditLogger $audit, private MutationMatcher $matcher, private Settings $settings) {}

    public function day(Carbon|string $date): ReconciliationDay
    {
        $date = Carbon::parse($date)->toDateString();
        $day = ReconciliationDay::query()->whereDate('date', $date)->first()
            ?? ReconciliationDay::query()->create(['date' => $date, 'status' => ReconDayStatus::Open]);

        if ($day->status === ReconDayStatus::Open) {
            $total = (int) Payment::query()->whereDate('confirmed_at', $date)->sum('amount');
            if ($day->system_total !== $total) {
                $day->system_total = $total;
                $day->save();
            }
        }

        return $day;
    }

    public function setMerchantTotal(ReconciliationDay $day, int $amount, User $admin): void
    {
        $this->assertOpen($day);
        $before = $day->merchant_total;
        $day->merchant_total = $amount;
        $day->save();
        $this->audit->log('recon.merchant_total', $day, ['merchant_total' => $before], ['merchant_total' => $amount, 'date' => $day->date->toDateString()], $admin);
    }

    /**
     * Pencocokan otomatis pembayaran ↔ mutasi GoPay dalam rentang waktu (FR-REK-03 v2.1, design §8.2).
     *
     * Kandidat: pembayaran unreconciled/needs_review (bukan transaksi TANPA_DANA) dan mutasi
     * unidentified/needs_review yang belum terhubung, di tanggal yang belum ditutup. Klaster seimbang
     * dipasangkan urut waktu, klaster tidak seimbang menjadi needs_review, klaster satu sisi kembali
     * ke unreconciled/unidentified.
     *
     * @return array{matched: int, needs_review_payments: int, needs_review_mutations: int}
     */
    public function autoMatch(Carbon $from, Carbon $to, User $admin): array
    {
        $tolerance = $this->settings->int('recon_time_tolerance_minutes') * 60;

        return DB::transaction(function () use ($from, $to, $admin, $tolerance): array {
            $closed = ReconciliationDay::query()
                ->where('status', ReconDayStatus::Closed)
                ->whereDate('date', '>=', $from->toDateString())
                ->whereDate('date', '<=', $to->toDateString())
                ->get()
                ->map(fn (ReconciliationDay $day): string => $day->date->toDateString())
                ->all();

            $payments = Payment::query()
                ->whereBetween('confirmed_at', [$from, $to])
                ->whereIn('recon_status', [ReconStatus::Unreconciled, ReconStatus::NeedsReview])
                ->whereHas('transaction', fn ($q) => $q->where('status', '!=', TransactionStatus::Unfunded))
                ->lockForUpdate()
                ->get()
                ->reject(fn (Payment $payment): bool => in_array($payment->confirmed_at->toDateString(), $closed, true))
                ->keyBy('id');
            $mutations = BankMutation::query()
                ->whereNull('payment_id')
                ->whereNotNull('occurred_at')
                ->whereBetween('occurred_at', [$from, $to])
                ->whereIn('status', [MutationStatus::Unidentified, MutationStatus::NeedsReview])
                ->lockForUpdate()
                ->get()
                ->reject(fn (BankMutation $mutation): bool => in_array($mutation->date->toDateString(), $closed, true))
                ->keyBy('id');

            $result = $this->matcher->pair(
                $payments->map(fn (Payment $p): array => ['id' => $p->id, 'amount' => $p->amount, 'at' => $p->confirmed_at])->values()->all(),
                $mutations->map(fn (BankMutation $m): array => ['id' => $m->id, 'amount' => $m->amount, 'at' => $m->occurred_at])->values()->all(),
                $tolerance,
            );

            foreach ($result['pairs'] as $paymentId => $mutationId) {
                $this->link($payments[$paymentId], $mutations[$mutationId], $admin, null, true);
            }
            foreach ($result['needs_review_payment_ids'] as $id) {
                $payments[$id]->fill(['recon_status' => ReconStatus::NeedsReview])->save();
            }
            foreach ($result['needs_review_mutation_ids'] as $id) {
                $mutations[$id]->fill(['status' => MutationStatus::NeedsReview])->save();
            }
            foreach ($result['unmatched_payment_ids'] as $id) {
                $payments[$id]->fill(['recon_status' => ReconStatus::Unreconciled])->save();
            }
            foreach ($result['unmatched_mutation_ids'] as $id) {
                $mutations[$id]->fill(['status' => MutationStatus::Unidentified])->save();
            }

            $summary = [
                'matched' => count($result['pairs']),
                'needs_review_payments' => count($result['needs_review_payment_ids']),
                'needs_review_mutations' => count($result['needs_review_mutation_ids']),
            ];
            if ($summary['matched'] + $summary['needs_review_payments'] + $summary['needs_review_mutations'] > 0) {
                $this->audit->log('recon.auto_matched', null, null, $summary + [
                    'from' => $from->toDateTimeString(),
                    'to' => $to->toDateTimeString(),
                    'tolerance_seconds' => $tolerance,
                ], $admin);
            }

            return $summary;
        });
    }

    /**
     * autoMatch satu tanggal, diperlebar toleransi di kedua sisi agar klaster dekat tengah malam ikut.
     *
     * @return array{matched: int, needs_review_payments: int, needs_review_mutations: int}
     */
    public function autoMatchDate(Carbon|string $date, User $admin): array
    {
        $date = Carbon::parse($date);
        $minutes = $this->settings->int('recon_time_tolerance_minutes');

        return $this->autoMatch($date->copy()->startOfDay()->subMinutes($minutes), $date->copy()->endOfDay()->addMinutes($minutes), $admin);
    }

    /**
     * Pencocokan manual satu pembayaran dengan satu mutasi (design §8.3). Nominal berbeda wajib diberi catatan.
     * Sesudahnya autoMatch dijalankan ulang untuk tanggal itu agar sisa klaster keluar dari tinjauan.
     */
    public function matchManually(Payment $payment, BankMutation $mutation, User $admin, ?string $note = null): void
    {
        $this->assertDayOpenFor($payment);
        $mutationDay = ReconciliationDay::query()->whereDate('date', $mutation->date)->first();
        if ($mutationDay !== null) {
            $this->assertOpen($mutationDay);
        }
        $note = trim((string) $note) === '' ? null : trim((string) $note);

        DB::transaction(function () use ($payment, $mutation, $admin, $note): void {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $mutation = BankMutation::query()->lockForUpdate()->findOrFail($mutation->id);
            if (! in_array($payment->recon_status, [ReconStatus::Unreconciled, ReconStatus::NeedsReview], true)) {
                throw ValidationException::withMessages(['payment' => 'Pembayaran ini sudah diperiksa. Reset dulu untuk mencocokkan ulang.']);
            }
            if ($mutation->payment_id !== null || ! in_array($mutation->status, [MutationStatus::Unidentified, MutationStatus::NeedsReview], true)) {
                throw ValidationException::withMessages(['mutation_id' => 'Mutasi ini sudah terhubung atau sudah ditutup.']);
            }
            if ($mutation->amount !== $payment->amount && $note === null) {
                throw ValidationException::withMessages(['note' => 'Nominal mutasi ('.rupiah($mutation->amount).') berbeda dari pembayaran ('.rupiah($payment->amount).'). Tulis catatan alasannya.']);
            }

            $this->link($payment, $mutation, $admin, $note, false);
        });

        $this->autoMatchDate($payment->confirmed_at, $admin);
    }

    private function link(Payment $payment, BankMutation $mutation, User $admin, ?string $note, bool $automatic): void
    {
        $mutation->fill(['payment_id' => $payment->id, 'status' => MutationStatus::Matched])->save();
        $payment->fill([
            'recon_status' => ReconStatus::Matched,
            'reconciled_by' => $admin->id,
            'reconciled_at' => now(),
            'recon_note' => $note,
        ])->save();
        $this->audit->log('recon.payment_matched', $payment, null, [
            'transaction' => $payment->transaction->number,
            'mutation_id' => $mutation->id,
            'amount' => $payment->amount,
            'mutation_amount' => $mutation->amount,
            'automatic' => $automatic,
            'note' => $note,
        ], $admin);
    }

    /**
     * Lepaskan mutasi yang terhubung ke pembayaran; mutasi kembali menjadi belum teridentifikasi.
     */
    private function detachMutation(Payment $payment): void
    {
        $payment->mutation()->update(['payment_id' => null, 'status' => MutationStatus::Unidentified]);
    }

    public function markNoMutation(Payment $payment, User $admin, ?string $note = null): void
    {
        $this->assertDayOpenFor($payment);

        DB::transaction(function () use ($payment, $admin, $note): void {
            $this->detachMutation($payment);
            $payment->fill([
                'recon_status' => ReconStatus::NoMutation,
                'reconciled_by' => $admin->id,
                'reconciled_at' => now(),
                'recon_note' => $note,
            ])->save();
            $this->audit->log('recon.payment_no_mutation', $payment, null, ['transaction' => $payment->transaction->number, 'note' => $note], $admin);
        });
    }

    public function resetPayment(Payment $payment, User $admin): void
    {
        $this->assertDayOpenFor($payment);
        if ($payment->transaction->payout_period_id !== null && $payment->transaction->payoutPeriod?->isDraft() === false) {
            throw ValidationException::withMessages(['payment' => 'Transaksi ini sudah masuk pencairan yang diajukan.']);
        }

        DB::transaction(function () use ($payment, $admin): void {
            $this->detachMutation($payment);
            $payment->fill(['recon_status' => ReconStatus::Unreconciled, 'reconciled_by' => null, 'reconciled_at' => null])->save();
            $this->audit->log('recon.payment_reset', $payment, null, ['transaction' => $payment->transaction->number], $admin);
        });
    }

    /**
     * Mutasi tanpa transaksi = dana belum teridentifikasi: tidak dicairkan, bukan pendapatan (FR-REK-08).
     */
    public function addUnidentified(ReconciliationDay $day, int $amount, ?string $time, ?string $merchantRef, ?string $note, ?int $auditLogId, User $admin): BankMutation
    {
        $this->assertOpen($day);
        if ($auditLogId !== null && ! AuditLog::query()->whereKey($auditLogId)->where('action', 'pos.cancelled')->exists()) {
            throw ValidationException::withMessages(['audit_log_id' => 'Log pembatalan tidak ditemukan.']);
        }

        $mutation = BankMutation::query()->create([
            'date' => $day->date->toDateString(),
            'occurred_at' => $time ? Carbon::parse($day->date->toDateString().' '.$time) : null,
            'amount' => $amount,
            'source' => BankMutation::SOURCE_MANUAL,
            'merchant_ref' => $merchantRef,
            'status' => MutationStatus::Unidentified,
            'audit_log_id' => $auditLogId,
            'note' => $note,
            'created_by' => $admin->id,
        ]);
        $this->audit->log('recon.unidentified_added', $mutation, null, [
            'amount' => $amount,
            'merchant_ref' => $merchantRef,
            'cancellation_log' => $auditLogId,
            'note' => $note,
        ], $admin);

        return $mutation;
    }

    public function markUnidentifiedReturned(BankMutation $mutation, User $admin, ?string $note): void
    {
        if ($mutation->status !== MutationStatus::Unidentified) {
            throw ValidationException::withMessages(['mutation' => 'Hanya dana belum teridentifikasi yang bisa ditandai dikembalikan.']);
        }
        $mutation->fill(['status' => MutationStatus::Returned, 'note' => trim(($mutation->note ?? '')."\n".($note ?? ''))])->save();
        $this->audit->log('recon.unidentified_returned', $mutation, ['status' => 'unidentified'], ['status' => 'returned', 'note' => $note], $admin);
    }

    public function close(ReconciliationDay $day, User $admin, ?string $note = null): void
    {
        $day = $this->day($day->date);
        $this->assertOpen($day);
        $unchecked = Payment::query()->whereDate('confirmed_at', $day->date)
            ->whereIn('recon_status', [ReconStatus::Unreconciled, ReconStatus::NeedsReview])->count();
        if ($unchecked > 0) {
            throw ValidationException::withMessages(['day' => "Masih ada {$unchecked} pembayaran yang belum dicek atau perlu tinjauan."]);
        }
        $inReview = BankMutation::query()->whereDate('date', $day->date)->where('status', MutationStatus::NeedsReview)->count();
        if ($inReview > 0) {
            throw ValidationException::withMessages(['day' => "Masih ada {$inReview} mutasi yang perlu tinjauan."]);
        }

        $day->fill(['status' => ReconDayStatus::Closed, 'closed_by' => $admin->id, 'closed_at' => now(), 'note' => $note])->save();
        $this->audit->log('recon.day_closed', $day, null, [
            'date' => $day->date->toDateString(),
            'merchant_total' => $day->merchant_total,
            'system_total' => $day->system_total,
            'difference' => $day->difference(),
        ], $admin);
    }

    public function reopen(ReconciliationDay $day, User $admin): void
    {
        $locked = Transaction::query()
            ->whereDate('paid_at', $day->date)
            ->whereHas('payoutPeriod', fn ($q) => $q->where('status', '!=', 'draft'))
            ->exists();
        if ($locked) {
            throw ValidationException::withMessages(['day' => 'Tanggal ini sudah masuk pencairan yang diajukan atau disetujui.']);
        }
        $day->fill(['status' => ReconDayStatus::Open, 'closed_by' => null, 'closed_at' => null])->save();
        $this->audit->log('recon.day_reopened', $day, null, ['date' => $day->date->toDateString()], $admin);
    }

    /**
     * Tutup sekaligus tanggal tanpa pembayaran dalam rentang (total merchant Rp0, PLAN D10).
     */
    public function closeEmptyDays(Carbon $from, Carbon $to, User $admin): int
    {
        $closed = 0;
        for ($date = $from->copy()->startOfDay(); $date->lte($to); $date->addDay()) {
            if (Payment::query()->whereDate('confirmed_at', $date)->exists()) {
                continue;
            }
            $day = $this->day($date);
            if ($day->status === ReconDayStatus::Closed) {
                continue;
            }
            $day->merchant_total ??= 0;
            $day->save();
            $this->close($day, $admin, 'Tidak ada transaksi.');
            $closed++;
        }

        return $closed;
    }

    /**
     * Admin mengusulkan TANPA_DANA bernominal; Dosen menyetujui (FR-REK-07, PLAN D4).
     */
    public function proposeUnfunded(Transaction $transaction, int $amount, string $reason, User $admin): UnfundedClaim
    {
        $existing = (int) $transaction->unfundedClaims()->whereIn('status', [ClaimStatus::Proposed, ClaimStatus::Approved])->sum('amount');
        if ($amount < 1 || $amount + $existing > $transaction->total) {
            throw ValidationException::withMessages(['amount' => 'Nominal TANPA_DANA harus antara Rp1 dan sisa total transaksi ('.rupiah($transaction->total - $existing).').']);
        }
        if ($transaction->status === TransactionStatus::Unfunded) {
            throw ValidationException::withMessages(['amount' => 'Transaksi ini sudah TANPA_DANA.']);
        }

        $claim = $transaction->unfundedClaims()->create([
            'amount' => $amount,
            'reason' => $reason,
            'proposed_by' => $admin->id,
            'status' => ClaimStatus::Proposed,
        ]);
        $this->audit->log('unfunded.proposed', $claim, null, ['transaction' => $transaction->number, 'amount' => $amount, 'reason' => $reason], $admin);

        return $claim;
    }

    public function decideUnfunded(UnfundedClaim $claim, User $dosen, bool $approve, ?string $note): void
    {
        if ($claim->status !== ClaimStatus::Proposed) {
            throw ValidationException::withMessages(['claim' => 'Usulan ini sudah diputuskan.']);
        }

        DB::transaction(function () use ($claim, $dosen, $approve, $note): void {
            $claim->fill([
                'status' => $approve ? ClaimStatus::Approved : ClaimStatus::Rejected,
                'decided_by' => $dosen->id,
                'decided_at' => now(),
                'decision_note' => $note,
            ])->save();

            if ($approve) {
                $transaction = $claim->transaction()->firstOrFail();
                $approvedTotal = (int) $transaction->unfundedClaims()->where('status', ClaimStatus::Approved)->sum('amount');
                if ($approvedTotal >= $transaction->total) {
                    $transaction->status = TransactionStatus::Unfunded;
                    $transaction->save();
                }
            }

            $this->audit->log($approve ? 'unfunded.approved' : 'unfunded.rejected', $claim, ['status' => 'proposed'], [
                'status' => $claim->status->value,
                'amount' => $claim->amount,
                'note' => $note,
            ], $dosen);
        });
    }

    private function assertOpen(ReconciliationDay $day): void
    {
        if ($day->status === ReconDayStatus::Closed) {
            throw ValidationException::withMessages(['day' => 'Tanggal ini sudah ditutup. Buka lagi dulu untuk mengubah.']);
        }
    }

    private function assertDayOpenFor(Payment $payment): void
    {
        $day = ReconciliationDay::query()->whereDate('date', $payment->confirmed_at)->first();
        if ($day !== null) {
            $this->assertOpen($day);
        }
    }
}
