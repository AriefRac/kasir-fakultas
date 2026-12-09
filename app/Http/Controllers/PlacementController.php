<?php

namespace App\Http\Controllers;

use App\Enums\PlacementStatus;
use App\Models\Placement;
use App\Models\Product;
use App\Models\Showcase;
use App\Services\AuditLogger;
use App\Services\Settings;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Penempatan (SCR-07, FR-MD-05, 06, 07). Satu pasangan produk-showcase hanya boleh punya satu penempatan aktif.
 */
class PlacementController extends Controller
{
    public function __construct(private AuditLogger $audit, private Settings $settings) {}

    public function store(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('create-master-data');
        Gate::authorize('create-placement-for', $product);

        $data = $request->validate([
            'showcase_id' => ['required', Rule::exists('showcases', 'id')->where('status', 'active')],
        ], [], ['showcase_id' => 'showcase']);

        $exists = $product->placements()->where('showcase_id', $data['showcase_id'])->where('status', PlacementStatus::Active)->exists();
        if ($exists) {
            throw ValidationException::withMessages(['showcase_id' => 'Produk ini sudah punya penempatan aktif di showcase tersebut.']);
        }

        try {
            $placement = $product->placements()->create([
                'showcase_id' => $data['showcase_id'],
                'stock' => 0,
                'starts_at' => now(),
                'status' => PlacementStatus::Active,
                'created_by' => $request->user()->id,
            ]);
        } catch (QueryException) {
            throw ValidationException::withMessages(['showcase_id' => 'Produk ini sudah punya penempatan aktif di showcase tersebut.']);
        }
        $this->audit->log('placement.created', $placement, null, ['product' => $product->code, 'showcase_id' => (int) $data['showcase_id']]);

        return back()->with('status', 'Penempatan baru ditambahkan.');
    }

    public function edit(Placement $placement): View
    {
        Gate::authorize('manage-master-data');
        $placement->load('product.supplier', 'showcase');

        return view('placements.edit', ['placement' => $placement, 'commissionBp' => $this->settings->commissionBp()]);
    }

    /**
     * Biaya showcase per penempatan: kosong = ikut showcase (PLAN D15). Tidak berlaku mundur (FR-MD-07).
     */
    public function update(Request $request, Placement $placement): RedirectResponse
    {
        Gate::authorize('manage-master-data');
        $data = $request->validate([
            'follow_showcase' => ['nullable', 'boolean'],
            'cold_fee_override' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        $placement->cold_fee_override = $request->boolean('follow_showcase') ? null : (int) ($data['cold_fee_override'] ?? 0);
        if ($placement->isDirty('cold_fee_override')) {
            $this->audit->log('placement.cold_fee_changed', $placement,
                ['cold_fee_override' => $placement->getOriginal('cold_fee_override')],
                ['cold_fee_override' => $placement->cold_fee_override]);
            $placement->save();
        }

        return redirect()->route('products.show', $placement->product_id)->with('status', 'Penempatan diperbarui.');
    }

    public function end(Request $request, Placement $placement): RedirectResponse
    {
        Gate::authorize('manage-master-data');
        if ($placement->stock !== 0) {
            throw ValidationException::withMessages(['placement' => 'Masih ada stok '.$placement->stock.'. Pindahkan atau retur stok dulu sebelum mengakhiri penempatan.']);
        }

        $placement->fill(['status' => PlacementStatus::Ended, 'ends_at' => now()])->save();
        $this->audit->log('placement.ended', $placement, ['status' => 'active'], ['status' => 'ended']);

        return back()->with('status', 'Penempatan diakhiri.');
    }

    /**
     * @return array<int, string>
     */
    public static function showcaseOptions(): array
    {
        return Showcase::query()->active()->pluck('name', 'id')->all();
    }
}
