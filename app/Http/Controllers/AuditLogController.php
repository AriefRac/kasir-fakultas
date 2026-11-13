<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Audit log (FR-AUD-01/02) dan log pembatalan kasir (FR-REK-08, PLAN D13).
 */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('view-audit');

        $logs = AuditLog::query()
            ->with('user')
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->input('action')))
            ->when($request->filled('user'), fn ($q) => $q->where('user_id', $request->integer('user')))
            ->when($request->filled('from'), fn ($q) => $q->where('created_at', '>=', Carbon::parse($request->input('from'))->startOfDay()))
            ->when($request->filled('to'), fn ($q) => $q->where('created_at', '<=', Carbon::parse($request->input('to'))->endOfDay()))
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        return view('audit.index', [
            'logs' => $logs,
            'actions' => collect(config('audit.actions')),
            'users' => User::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /**
     * Pembatalan transaksi setelah Bayar, difilter nominal dan rentang waktu.
     */
    public function cancellations(Request $request): View
    {
        Gate::authorize('view-audit');
        $amount = Money::parse($request->input('amount'));

        $logs = AuditLog::query()
            ->with('user')
            ->where('action', 'pos.cancelled')
            ->when($request->filled('from'), fn ($q) => $q->where('created_at', '>=', Carbon::parse($request->input('from'))->startOfDay()))
            ->when($request->filled('to'), fn ($q) => $q->where('created_at', '<=', Carbon::parse($request->input('to'))->endOfDay()))
            ->latest('id')
            ->get()
            ->when($amount !== null, fn ($c) => $c->filter(fn (AuditLog $log) => (int) ($log->after['total'] ?? -1) === $amount))
            ->values();

        return view('audit.cancellations', ['logs' => $logs, 'amount' => $amount]);
    }
}
