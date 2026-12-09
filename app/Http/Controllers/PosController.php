<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMode;
use App\Enums\PlacementStatus;
use App\Enums\RecordStatus;
use App\Models\PosCheckout;
use App\Models\Product;
use App\Models\Showcase;
use App\Models\Transaction;
use App\Services\CheckoutService;
use App\Services\PriceCalculator;
use App\Services\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Layar kasir (SCR-13..15, FR-POS-01..08). Respons ke browser tidak pernah memuat komisi atau hak supplier.
 */
class PosController extends Controller
{
    public function __construct(
        private CheckoutService $checkouts,
        private Settings $settings,
        private PriceCalculator $prices,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('use-pos');
        $commissionBp = $this->settings->commissionBp();

        $products = Product::query()
            ->where('status', RecordStatus::Active)
            ->with(['activePlacements' => fn ($q) => $q->whereHas('showcase', fn ($s) => $s->where('status', RecordStatus::Active))->with('showcase'), 'activePlacements.product'])
            ->whereHas('activePlacements')
            ->orderBy('name')
            ->get()
            ->filter(fn (Product $p) => $p->activePlacements->isNotEmpty())
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'category' => $product->category,
                'placements' => $product->activePlacements->sortBy('showcase_id')->map(fn ($placement) => [
                    'id' => $placement->id,
                    'showcase_id' => $placement->showcase_id,
                    'showcase_name' => $placement->showcase->name,
                    'showcase_icon' => $placement->showcase->icon(),
                    'is_cold' => $placement->isCold(),
                    'stock' => $placement->stock,
                    'price' => $this->prices->forPlacement($placement, $commissionBp)['final_selling_price'],
                ])->values()->all(),
            ])
            ->values();

        $open = $this->checkouts->openCheckoutFor($request->user());

        return view('pos.index', [
            'config' => [
                'products' => $products,
                'showcases' => Showcase::query()->active()->whereHas('placements', fn ($q) => $q->where('status', PlacementStatus::Active))->orderBy('id')->get()
                    ->map(fn (Showcase $s) => ['id' => $s->id, 'name' => $s->name, 'is_cold' => $s->isCold(), 'icon' => $s->icon()]),
                'openCheckout' => $open ? $this->checkoutPayload($open) : null,
                'allowNegative' => $this->settings->bool('allow_negative_stock'),
                'routes' => [
                    'open' => route('pos.open'),
                    'confirm' => route('pos.confirm', '__ID__'),
                    'cancel' => route('pos.cancel', '__ID__'),
                ],
                'notice' => session('status'),
            ],
        ]);
    }

    /**
     * Kasir menekan Bayar: stok dicek, harga dikunci server (FR-STK-05, PLAN D2).
     */
    public function open(Request $request): JsonResponse
    {
        Gate::authorize('use-pos');
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.placement_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $checkout = $this->checkouts->open($request->user(), $data['items']);

        return response()->json(['checkout' => $this->checkoutPayload($checkout)], 201);
    }

    /**
     * "Pembayaran diterima": transaksi disimpan LUNAS (FR-POS-05, 08).
     */
    public function confirm(Request $request, PosCheckout $checkout): JsonResponse
    {
        Gate::authorize('use-pos');
        $data = $request->validate([
            'mode' => ['required', Rule::enum(PaymentMode::class)],
            'received_amount' => ['nullable', 'required_if:mode,overpaid', 'integer', 'min:1'],
            'payments' => ['nullable', 'array', 'max:5'],
            'payments.*.amount' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], ['mode' => 'jenis konfirmasi', 'received_amount' => 'nominal masuk', 'payments.*.amount' => 'nominal', 'note' => 'catatan']);

        $payments = array_map(fn (array $payment): array => ['amount' => (int) $payment['amount']], $data['payments'] ?? []);
        $transaction = $this->checkouts->confirm(
            $checkout,
            $request->user(),
            PaymentMode::from($data['mode']),
            isset($data['received_amount']) ? (int) $data['received_amount'] : null,
            $payments,
            $data['note'] ?? null,
        );

        return response()->json([
            'transaction' => $transaction->number,
            'redirect' => route('pos.receipt', $transaction),
        ]);
    }

    /**
     * Batalkan setelah Bayar: alasan wajib (FR-POS-06).
     */
    public function cancel(Request $request, PosCheckout $checkout): JsonResponse
    {
        Gate::authorize('use-pos');
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [], ['reason' => 'alasan']);

        $this->checkouts->cancel($checkout, $request->user(), $data['reason']);

        return response()->json(['ok' => true]);
    }

    public function receipt(Transaction $transaction): View
    {
        Gate::authorize('view-transaction', $transaction);
        $transaction->load(['items', 'payments', 'cashier', 'overpayment']);

        return view('pos.receipt', ['transaction' => $transaction]);
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutPayload(PosCheckout $checkout): array
    {
        return [
            'id' => $checkout->id,
            'total' => $checkout->total,
            'items' => $checkout->publicItems(),
        ];
    }
}
