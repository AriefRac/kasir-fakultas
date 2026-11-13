<?php

namespace App\Http\Controllers;

use App\Enums\OpnameStatus;
use App\Enums\Role;
use App\Models\Showcase;
use App\Models\StockOpname;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Stok opname per showcase (SCR-12, FR-STK-06): input Kasir disetujui Admin, input Admin disetujui Dosen.
 */
class StockOpnameController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function index(Request $request): View
    {
        Gate::authorize('view-stock');
        $user = $request->user();

        $opnames = StockOpname::query()
            ->with(['showcase', 'counter', 'approver'])
            ->withCount(['lines as diff_lines' => fn ($q) => $q->where('difference', '!=', 0)])
            ->when($user->isKasir(), fn ($q) => $q->where('counted_by', $user->id))
            ->when($user->isDosen(), fn ($q) => $q->where('counter_role', Role::Admin))
            ->latest()
            ->paginate(25);

        return view('stock.opnames.index', ['opnames' => $opnames]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('record-stock');
        $showcase = $request->filled('showcase') ? Showcase::query()->active()->find($request->integer('showcase')) : null;

        return view('stock.opnames.create', [
            'showcases' => Showcase::query()->active()->orderBy('id')->get(),
            'showcase' => $showcase,
            'placements' => $showcase?->activePlacements()->with('product')->get()->sortBy('product.name') ?? collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('record-stock');
        $data = $request->validate([
            'showcase_id' => ['required', Rule::exists('showcases', 'id')->where('status', 'active')],
            'counts' => ['required', 'array'],
            'counts.*' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $opname = $this->stock->submitOpname(Showcase::query()->findOrFail($data['showcase_id']), $data['counts'], $request->user(), $data['note'] ?? null);
        $approver = $opname->approverRole() === Role::Dosen ? 'Dosen Pengawas' : 'Admin';

        return redirect()->route('stock.opnames.show', $opname)->with('status', "Opname {$opname->code} disimpan dan menunggu persetujuan {$approver}. Stok belum berubah.");
    }

    public function show(StockOpname $opname): View
    {
        Gate::authorize('view-stock');
        $user = auth()->user();
        abort_if($user->isKasir() && $opname->counted_by !== $user->id, 403);
        $opname->load(['showcase', 'counter', 'approver', 'lines.placement.product']);

        return view('stock.opnames.show', [
            'opname' => $opname,
            'canDecide' => $opname->status === OpnameStatus::Submitted && Gate::allows('decide-opname', $opname),
        ]);
    }

    public function decide(Request $request, StockOpname $opname): RedirectResponse
    {
        Gate::authorize('decide-opname', $opname);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $this->stock->decideOpname($opname, $request->user(), $data['decision'] === 'approve', $data['note'] ?? null);

        return back()->with('status', $data['decision'] === 'approve' ? 'Opname disetujui; stok disesuaikan dengan hitungan fisik.' : 'Opname ditolak; stok tidak berubah.');
    }
}
