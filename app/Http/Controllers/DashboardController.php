<?php

namespace App\Http\Controllers;

use App\Enums\MovementStatus;
use App\Enums\OpnameStatus;
use App\Enums\OverpaymentStatus;
use App\Enums\PayoutPeriodStatus;
use App\Enums\ReconDayStatus;
use App\Enums\RefundStatus;
use App\Enums\Role;
use App\Models\Overpayment;
use App\Models\Payment;
use App\Models\PayoutPeriod;
use App\Models\ReconciliationDay;
use App\Models\Refund;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Ringkasan hari ini (FR-DSB-01, opsional) dan daftar pekerjaan yang menunggu.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $today = today();
        $todayItems = TransactionItem::query()->whereHas('transaction', fn ($q) => $q->whereDate('paid_at', $today));

        $omzet = (int) Transaction::query()->whereDate('paid_at', $today)->sum('total');
        $markup = (int) (clone $todayItems)->sum(DB::raw('markup_unit * qty'));
        $cold = (int) (clone $todayItems)->sum(DB::raw('cold_fee * qty'));
        $count = Transaction::query()->whereDate('paid_at', $today)->count();

        $topProducts = (clone $todayItems)
            ->select('product_name', 'showcase_name', 'is_cold', DB::raw('sum(qty) as qty'), DB::raw('sum(subtotal) as amount'))
            ->groupBy('product_name', 'showcase_name', 'is_cold')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        $week = collect(range(6, 0))->map(function (int $daysAgo) {
            $date = today()->subDays($daysAgo);

            return ['date' => $date, 'total' => (int) Transaction::query()->whereDate('paid_at', $date)->sum('total')];
        });

        $cashiers = Transaction::query()
            ->with('cashier')
            ->whereDate('paid_at', $today)
            ->select('cashier_id', DB::raw('count(*) as trx'), DB::raw('sum(total) as amount'))
            ->groupBy('cashier_id')
            ->get();

        $unreconciledDays = Payment::query()
            ->where('recon_status', 'unreconciled')
            ->whereDate('confirmed_at', '<', $today)
            ->pluck('confirmed_at')
            ->map(fn ($at) => $at->toDateString())
            ->unique()
            ->count();

        $todos = [
            ['Hari belum direkonsiliasi', $unreconciledDays, route('recon.index'), 'qr-code'],
            ['Rusak/kedaluwarsa perlu diverifikasi', StockMovement::query()->where('status', MovementStatus::Pending)->count(), route('stock.movements', ['status' => 'pending']), 'package'],
            ['Opname kasir menunggu persetujuan', StockOpname::query()->where('status', OpnameStatus::Submitted)->where('counter_role', Role::Kasir)->count(), route('stock.opnames.index'), 'clipboard-check'],
            ['Refund disetujui, belum ditransfer', Refund::query()->where('status', RefundStatus::Approved)->count(), route('refunds.index', ['status' => 'approved']), 'undo-2'],
            ['Kelebihan bayar belum dikembalikan', Overpayment::query()->where('status', OverpaymentStatus::Open)->count(), route('overpayments.index'), 'wallet'],
        ];

        return view('dashboard', [
            'omzet' => $omzet,
            'markup' => $markup,
            'cold' => $cold,
            'count' => $count,
            'topProducts' => $topProducts,
            'week' => $week,
            'cashiers' => $cashiers,
            'todos' => $todos,
            'period' => PayoutPeriod::query()->latest('ends_at')->first(),
            'openDays' => ReconciliationDay::query()->where('status', ReconDayStatus::Open)->count(),
            'submitted' => PayoutPeriod::query()->where('status', PayoutPeriodStatus::Submitted)->count(),
        ]);
    }
}
