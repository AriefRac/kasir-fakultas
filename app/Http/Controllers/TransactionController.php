<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use App\Services\RefundService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Riwayat transaksi (SCR-16, LAP-01). Kasir hanya melihat transaksinya sendiri (PLAN D8).
 */
class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->input('q'));

        $base = Transaction::query()
            ->visibleTo($user)
            ->when($request->filled('date'), fn ($q) => $q->whereDate('paid_at', $request->input('date')))
            ->when(! $user->isKasir() && $request->filled('cashier'), fn ($q) => $q->where('cashier_id', $request->integer('cashier')))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('number', 'like', '%'.$search.'%')
                ->orWhereHas('payments', fn ($p) => $p->where('reference_number', 'like', '%'.$search.'%'))));

        $counts = (clone $base)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        $transactions = (clone $base)
            ->with(['items', 'payments', 'cashier'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->latest('paid_at')
            ->paginate(25)
            ->withQueryString();

        return view('transactions.index', [
            'transactions' => $transactions,
            'counts' => $counts,
            'search' => $search,
            'cashiers' => $user->isKasir() ? collect() : User::query()->whereIn('role', ['kasir', 'admin'])->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function show(Transaction $transaction, RefundService $refunds): View
    {
        Gate::authorize('view-transaction', $transaction);
        $transaction->load(['items', 'payments.mutation', 'cashier', 'overpayment', 'refunds.items', 'refunds.requester', 'unfundedClaims.proposer']);

        return view('transactions.show', [
            'transaction' => $transaction,
            'pending' => $refunds->pendingQuantities($transaction),
            'canRefund' => Gate::allows('request-refund', $transaction),
            'canSeeCost' => Gate::allows('view-cost'),
        ]);
    }
}
