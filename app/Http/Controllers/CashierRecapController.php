<?php

namespace App\Http\Controllers;

use App\Models\Refund;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Rekap per kasir dan rentang waktu: jumlah transaksi dan total QRIS LUNAS (SCR-17, FR-KSR-01).
 */
class CashierRecapController extends Controller
{
    public function __invoke(Request $request): View
    {
        Gate::authorize('view-cashier-recap');

        $from = Carbon::parse($request->input('from', today()->toDateString()))->startOfDay();
        $to = Carbon::parse($request->input('to', today()->toDateString()))->endOfDay();

        $rows = Transaction::query()
            ->whereBetween('paid_at', [$from, $to])
            ->when($request->filled('cashier'), fn ($q) => $q->where('cashier_id', $request->integer('cashier')))
            ->select(
                'cashier_id',
                DB::raw('count(*) as trx'),
                DB::raw('sum(total) as amount'),
                DB::raw('sum(case when served_by_admin = 1 then 1 else 0 end) as by_admin'),
                DB::raw('sum(case when self_supplied = 1 then 1 else 0 end) as self_supplied'),
                DB::raw('min(paid_at) as first_at'),
                DB::raw('max(paid_at) as last_at'),
            )
            ->groupBy('cashier_id')
            ->get();

        $users = User::query()->whereIn('id', $rows->pluck('cashier_id'))->get()->keyBy('id');
        $refunds = Refund::query()
            ->whereHas('transaction', fn ($q) => $q->whereBetween('paid_at', [$from, $to]))
            ->with('transaction:id,cashier_id')
            ->get()
            ->groupBy(fn (Refund $r) => $r->transaction->cashier_id);

        return view('cashier-recap', [
            'rows' => $rows,
            'users' => $users,
            'refunds' => $refunds,
            'from' => $from,
            'to' => $to,
            'cashiers' => User::query()->whereIn('role', ['kasir', 'admin'])->orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
