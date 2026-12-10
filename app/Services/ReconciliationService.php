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
 * Keputusan O1 (sementara): keduanya dipakai. Admin mengisi total harian merchant
 * (selisih ditampilkan) dan mencentang status per pembayaran; hari baru bisa ditutup
 * jika semua pembayaran tanggal itu sudah berstatus COCOK atau TRANSAKSI_TANPA_MUTASI.
 */
class ReconciliationService
{
    public function __construct(private AuditLogger $audit) {}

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
     * Tandai pembayaran COCOK dengan mutasi merchant (nominal mutasi bisa berbeda, misalnya dana masuk sebagian).
     */
    public function matchPayment(Payment $payment, User $admin, ?int $mutationAmount = null, ?string $note = null): void
    {
        $this->assertDayOpenFor($payment);

        DB::transaction(function () use ($payment, $admin, $mutationAmount, $note): void {
            $payment->mutation()->delete();
            BankMutation::query()->create([
                'date' => $payment->confirmed_at->toDateString(),
                'occurred_at' => $payment->confirmed_at,
                'amount' => $mutationAmount ?? $payment->amount,
                'payment_id' => $payment->id,
                'status' => MutationStatus::Matched,
                'note' => $note,
                'created_by' => $admin->id,
            ]);
            $payment->fill([
                'recon_status' => ReconStatus::Matched,
                'reconciled_by' => $admin->id,
                'reconciled_at' => now(),
                'recon_note' => $note,
            ])->save();
            $this->audit->log('recon.payment_matched', $payment, null, [
                'transaction' => $payment->transaction->number,
                'amount' => $mutationAmount ?? $payment->amount,
                'note' => $note,
            ], $admin);
        });
    }

    public function markNoMutation(Payment $payment, User $admin, ?string $note = null): void
    {
        $this->assertDayOpenFor($payment);

        DB::transaction(function () use ($payment, $admin, $note): void {
            $payment->mutation()->delete();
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
            $payment->mutation()->delete();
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
        if ($day->merchant_total === null) {
            throw ValidationException::withMessages(['merchant_total' => 'Isi total harian dari aplikasi merchant dulu (boleh Rp0).']);
        }
        $unreconciled = Payment::query()->whereDate('confirmed_at', $day->date)->where('recon_status', ReconStatus::Unreconciled)->count();
        if ($unreconciled > 0) {
            throw ValidationException::withMessages(['day' => "Masih ada {$unreconciled} pembayaran yang belum dicek."]);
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
