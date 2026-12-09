<?php

namespace App\Http\Controllers;

use App\Enums\MovementStatus;
use App\Enums\RecordStatus;
use App\Enums\StockMovementType;
use App\Models\Placement;
use App\Models\Product;
use App\Models\Showcase;
use App\Models\StockMovement;
use App\Models\StockReceipt;
use App\Models\Supplier;
use App\Services\StockService;
use App\Support\PdfRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stok titipan per showcase (SCR-08..11, FR-STK-01, 03, 04, 08).
 */
class StockController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function index(Request $request): View
    {
        Gate::authorize('view-stock');

        $showcases = Showcase::query()->active()->orderBy('id')->get();
        $products = Product::query()
            ->with(['supplier', 'activePlacements'])
            ->whereHas('activePlacements')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%'))
            ->when($request->filled('showcase'), fn ($q) => $q->whereHas('activePlacements', fn ($w) => $w->where('showcase_id', $request->integer('showcase'))))
            ->orderBy('name')
            ->get();

        return view('stock.index', [
            'showcases' => $showcases,
            'products' => $products,
            'pendingCount' => StockMovement::query()->where('status', MovementStatus::Pending)->count(),
        ]);
    }

    public function movements(Request $request): View
    {
        Gate::authorize('view-stock');

        $movements = StockMovement::query()
            ->with(['placement.product', 'placement.showcase', 'user', 'verifier'])
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('showcase'), fn ($q) => $q->whereHas('placement', fn ($w) => $w->where('showcase_id', $request->integer('showcase'))))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('occurred_at', $request->input('date')))
            ->latest('occurred_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('stock.movements', [
            'movements' => $movements,
            'showcases' => Showcase::query()->orderBy('id')->pluck('name', 'id'),
        ]);
    }

    public function createReceipt(Request $request): View
    {
        Gate::authorize('record-stock');
        $supplier = $request->filled('supplier') ? Supplier::query()->find($request->integer('supplier')) : null;

        return view('stock.receipt-create', [
            'suppliers' => Supplier::query()->where('status', RecordStatus::Active)->orderBy('name')->pluck('name', 'id'),
            'supplier' => $supplier,
            'placements' => $supplier
                ? Placement::query()->active()->with(['product', 'showcase'])
                    ->whereHas('product', fn ($q) => $q->where('supplier_id', $supplier->id)->where('status', RecordStatus::Active))
                    ->get()->sortBy(fn (Placement $p) => $p->product->name.$p->showcase_id)
                : collect(),
        ]);
    }

    public function storeReceipt(Request $request): RedirectResponse
    {
        Gate::authorize('record-stock');
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'lines' => ['required', 'array'],
            'lines.*.placement_id' => ['required', 'integer', 'exists:placements,id'],
            'lines.*.qty' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'lines.*.expiry_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $receipt = $this->stock->receive(Supplier::query()->findOrFail($data['supplier_id']), array_values($data['lines']), $request->user(), $data['note'] ?? null);

        return redirect()->route('stock.receipts.show', $receipt)->with('status', 'Barang masuk dicatat. Unduh tanda terima titip untuk dikirim ke supplier.');
    }

    public function showReceipt(StockReceipt $receipt): View
    {
        Gate::authorize('record-stock');
        $receipt->load(['supplier', 'receiver', 'movements.placement.product', 'movements.placement.showcase']);

        return view('stock.receipt-show', ['receipt' => $receipt]);
    }

    /**
     * Tanda terima titip: versi Admin memuat harga jual dasar; versi Kasir tidak (FR-STK-01).
     */
    public function receiptPdf(Request $request, StockReceipt $receipt): Response
    {
        Gate::authorize('record-stock');
        $withCost = $request->input('versi') === 'admin';
        abort_if($withCost && ! Gate::allows('view-cost'), 403);

        $receipt->load(['supplier', 'receiver', 'movements.placement.product', 'movements.placement.showcase']);

        return PdfRenderer::download('pdf.stock-receipt', [
            'title' => 'Tanda Terima Titip Barang',
            'receipt' => $receipt,
            'withCost' => $withCost,
            'meta' => [
                'No. tanda terima' => $receipt->code,
                'Supplier' => $receipt->supplier->code.' · '.$receipt->supplier->name,
                'Tanggal terima' => wib_datetime($receipt->received_at).' WIB',
                'Versi' => $withCost ? 'Admin (dengan harga jual dasar)' : 'Kasir / supplier',
            ],
        ], 'tanda-terima_'.$receipt->code.($withCost ? '_admin' : '').'.pdf');
    }

    public function createTransfer(): View
    {
        Gate::authorize('record-stock');

        $placements = Placement::query()->active()->with(['product', 'showcase'])
            ->whereIn('product_id', Placement::query()->active()->select('product_id')->groupBy('product_id')->havingRaw('count(*) > 1'))
            ->get()
            ->sortBy(fn (Placement $p) => $p->product->name.$p->showcase_id)
            ->values();

        return view('stock.transfer', ['placements' => $placements]);
    }

    public function storeTransfer(Request $request): RedirectResponse
    {
        Gate::authorize('record-stock');
        $data = $request->validate([
            'from_placement_id' => ['required', 'exists:placements,id'],
            'to_placement_id' => ['required', 'exists:placements,id', 'different:from_placement_id'],
            'qty' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:500'],
        ], ['to_placement_id.different' => 'Showcase tujuan harus berbeda dari asal.'], ['qty' => 'qty']);

        $from = Placement::query()->with('product', 'showcase')->findOrFail($data['from_placement_id']);
        $to = Placement::query()->with('showcase')->findOrFail($data['to_placement_id']);
        $this->stock->transfer($from, $to, (int) $data['qty'], $request->user(), $data['note'] ?? null);

        return redirect()->route('stock.index')->with('status', "{$data['qty']} {$from->product->name} dipindah dari {$from->showcase->name} ke {$to->showcase->name}. Harga jual mengikuti showcase tujuan.");
    }

    public function createOutgoing(): View
    {
        Gate::authorize('record-stock');

        return view('stock.outgoing', [
            'placements' => Placement::query()->active()->with(['product.supplier', 'showcase'])->get()->sortBy(fn (Placement $p) => $p->product->name.$p->showcase_id),
        ]);
    }

    /**
     * Retur ke supplier, rusak, kedaluwarsa (FR-STK-03).
     */
    public function storeOutgoing(Request $request): RedirectResponse
    {
        Gate::authorize('record-stock');
        $data = $request->validate([
            'type' => ['required', Rule::in([StockMovementType::ReturnToSupplier->value, StockMovementType::Damaged->value, StockMovementType::Expired->value])],
            'placement_id' => ['required', 'exists:placements,id'],
            'qty' => ['required', 'integer', 'min:1'],
            'note' => ['required', 'string', 'max:500'],
            'expiry_date' => ['nullable', 'date'],
        ], [], ['type' => 'jenis', 'placement_id' => 'barang', 'note' => 'alasan']);

        $placement = Placement::query()->with('product')->findOrFail($data['placement_id']);
        $type = StockMovementType::from($data['type']);
        $user = $request->user();

        if ($type === StockMovementType::ReturnToSupplier) {
            $this->stock->returnToSupplier($placement, (int) $data['qty'], $user, $data['note']);
            $message = 'Retur ke supplier dicatat.';
        } else {
            $movement = $this->stock->recordLoss($placement, $type, (int) $data['qty'], $user, $data['note'], $data['expiry_date'] ?? null);
            $message = $movement->status === MovementStatus::Pending
                ? 'Dicatat dan menunggu verifikasi Admin. Stok berkurang setelah diverifikasi.'
                : 'Dicatat dan langsung terverifikasi. Kerugian ditanggung supplier.';
        }

        return redirect()->route('stock.movements')->with('status', $message);
    }

    public function verify(Request $request, StockMovement $movement): RedirectResponse
    {
        Gate::authorize('verify-stock');
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $this->stock->verifyLoss($movement, $request->user(), $data['decision'] === 'approve', $data['note'] ?? null);

        return back()->with('status', $data['decision'] === 'approve' ? 'Catatan diverifikasi; stok dikurangi.' : 'Catatan ditolak; stok tidak berubah.');
    }
}
