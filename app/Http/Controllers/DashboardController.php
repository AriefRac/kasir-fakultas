<?php

namespace App\Http\Controllers;

use App\Enums\DashboardPeriod;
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
 * Ringkasan per periode (FR-DSB-01, opsional), tren omzet 12 bulan, dan daftar pekerjaan yang menunggu.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $today = today();
        $selectedPeriod = DashboardPeriod::tryFrom((string) $request->query('period')) ?? DashboardPeriod::Today;
        [$start, $end] = $selectedPeriod->range();
        [$previousStart, $previousEnd] = $selectedPeriod->previousRange();

        $paidInPeriod = fn ($query) => $query->whereBetween('paid_at', [$start, $end]);
        $periodItems = TransactionItem::query()->whereHas('transaction', $paidInPeriod);

        $omzet = (int) Transaction::query()->tap($paidInPeriod)->sum('total');
        $markup = (int) (clone $periodItems)->sum(DB::raw('markup_unit * qty'));
        $cold = (int) (clone $periodItems)->sum(DB::raw('cold_fee * qty'));
        $count = Transaction::query()->tap($paidInPeriod)->count();

        $topProducts = (clone $periodItems)
            ->select('product_name', 'showcase_name', 'is_cold', DB::raw('sum(qty) as qty'), DB::raw('sum(subtotal) as amount'))
            ->groupBy('product_name', 'showcase_name', 'is_cold')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        $showcaseSales = (clone $periodItems)
            ->select('showcase_name', DB::raw('sum(qty) as qty'), DB::raw('sum(subtotal) as amount'))
            ->groupBy('showcase_name')
            ->orderByDesc('amount')
            ->get();
        $itemsSold = (int) $showcaseSales->sum('qty');
        $previousItemsSold = (int) TransactionItem::query()
            ->whereHas('transaction', fn ($query) => $query->whereBetween('paid_at', [$previousStart, $previousEnd]))
            ->sum('qty');

        $months = collect(range(11, 0))->map(function (int $monthsAgo) use ($today) {
            $month = $today->toImmutable()->startOfMonth()->subMonths($monthsAgo);

            return [
                'month' => $month,
                'total' => (int) Transaction::query()->whereBetween('paid_at', [$month, $month->endOfMonth()])->sum('total'),
            ];
        });

        $cashiers = Transaction::query()
            ->with('cashier')
            ->tap($paidInPeriod)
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
            'months' => $months,
            'showcaseSales' => $showcaseSales,
            'itemsSold' => $itemsSold,
            'itemsChange' => $previousItemsSold > 0 ? round(($itemsSold - $previousItemsSold) / $previousItemsSold * 100, 1) : null,
            'selectedPeriod' => $selectedPeriod,
            'greeting' => $this->greeting(),
            'cashiers' => $cashiers,
            'todos' => $todos,
            'period' => PayoutPeriod::query()->latest('ends_at')->first(),
            'openDays' => ReconciliationDay::query()->where('status', ReconDayStatus::Open)->count(),
            'submitted' => PayoutPeriod::query()->where('status', PayoutPeriodStatus::Submitted)->count(),
        ]);
    }

    /**
     * Salam menurut jam WIB.
     */
    private function greeting(): string
    {
        return match (true) {
            now()->hour < 11 => 'Selamat pagi',
            now()->hour < 15 => 'Selamat siang',
            now()->hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }
}
