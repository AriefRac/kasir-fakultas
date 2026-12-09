<?php

namespace App\Http\Controllers;

use App\Enums\PlacementStatus;
use App\Enums\RecordStatus;
use App\Models\Placement;
use App\Models\Product;
use App\Models\Showcase;
use App\Models\Supplier;
use App\Services\AuditLogger;
use App\Services\Settings;
use App\Support\Codes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;

/**
 * Produk & penempatan (SCR-05, FR-MD-02, 06, 07, 09, 10).
 */
class ProductController extends Controller
{
    public function __construct(private AuditLogger $audit, private Settings $settings) {}

    public function index(Request $request): View
    {
        Gate::authorize('view-master-data');

        $products = Product::query()
            ->with(['supplier', 'activePlacements.showcase'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->string('q').'%')
                ->orWhere('code', 'like', '%'.$request->string('q').'%')))
            ->when($request->filled('supplier'), fn ($q) => $q->where('supplier_id', $request->integer('supplier')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'suppliers' => Supplier::query()->orderBy('name')->pluck('name', 'id'),
            'commissionBp' => $this->settings->commissionBp(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create-master-data');

        return view('products.create', [
            'suppliers' => Supplier::query()->where('status', RecordStatus::Active)->orderBy('name')->get(),
            'showcases' => Showcase::query()->active()->orderBy('id')->get(),
            'commissionBp' => $this->settings->commissionBp(),
            'selectedSupplier' => $request->integer('supplier') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create-master-data');
        $data = $request->validate([
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('status', 'active')],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:60'],
            'base_selling_price' => ['required', 'integer', 'min:1', 'max:100000000'],
            'showcases' => ['required', 'array', 'min:1'],
            'showcases.*' => [Rule::exists('showcases', 'id')->where('status', 'active')],
        ], [
            'showcases.required' => 'Pilih minimal satu showcase.',
        ], [
            'supplier_id' => 'supplier', 'name' => 'nama produk', 'base_selling_price' => 'harga jual dasar', 'category' => 'kategori',
        ]);

        $supplier = Supplier::query()->findOrFail($data['supplier_id']);
        Gate::authorize('create-placement-for', $supplier);

        $product = DB::transaction(function () use ($data, $request): Product {
            $product = Product::query()->create([
                'code' => Codes::next('products', 'PRD-'),
                'name' => $data['name'],
                'supplier_id' => $data['supplier_id'],
                'base_selling_price' => $data['base_selling_price'],
                'category' => $data['category'] ?? null,
                'status' => RecordStatus::Active,
                'created_by' => $request->user()->id,
            ]);
            $this->audit->log('product.created', $product, null, [
                ...$product->only(['code', 'name', 'supplier_id', 'base_selling_price', 'category']),
                'by_dosen' => $request->user()->isDosen(),
            ]);

            foreach (array_unique($data['showcases']) as $showcaseId) {
                $placement = $product->placements()->create([
                    'showcase_id' => $showcaseId,
                    'stock' => 0,
                    'starts_at' => now(),
                    'status' => PlacementStatus::Active,
                    'created_by' => $request->user()->id,
                ]);
                $this->audit->log('placement.created', $placement, null, ['product' => $product->code, 'showcase_id' => (int) $showcaseId]);
            }

            return $product;
        });

        return redirect()->route('products.show', $product)
            ->with('status', 'Produk '.$product->name.' ditambahkan dengan '.count(array_unique($data['showcases'])).' penempatan. Catat barang masuk agar bisa dijual.');
    }

    public function show(Product $product): View
    {
        Gate::authorize('view-master-data');
        $product->load(['supplier', 'placements.showcase', 'creator']);
        $usedShowcases = $product->placements->where('status', PlacementStatus::Active)->pluck('showcase_id');

        return view('products.show', [
            'product' => $product,
            'commissionBp' => $this->settings->commissionBp(),
            'availableShowcases' => Showcase::query()->active()->whereNotIn('id', $usedShowcases)->get(),
        ]);
    }

    public function edit(Product $product): View
    {
        Gate::authorize('manage-master-data');

        return view('products.edit', [
            'product' => $product->load('supplier', 'activePlacements.showcase'),
            'commissionBp' => $this->settings->commissionBp(),
        ]);
    }

    /**
     * Harga jual dasar hanya diubah Admin dan berlaku untuk penjualan setelahnya (FR-MD-02, 07).
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('manage-master-data');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:60'],
            'base_selling_price' => ['required', 'integer', 'min:1', 'max:100000000'],
            'status' => ['required', new Enum(RecordStatus::class)],
        ], [], ['name' => 'nama produk', 'base_selling_price' => 'harga jual dasar']);

        DB::transaction(function () use ($product, $data): void {
            $product->fill($data);
            if ($product->isDirty('base_selling_price')) {
                $this->audit->log('product.base_selling_price_changed', $product,
                    ['base_selling_price' => $product->getOriginal('base_selling_price')],
                    ['base_selling_price' => $product->base_selling_price]);
            }
            $this->audit->logChanges('product.updated', $product, ['name', 'category', 'status']);
            $product->save();
        });

        return redirect()->route('products.show', $product)->with('status', 'Produk diperbarui. Harga baru berlaku untuk penjualan berikutnya.');
    }

    /**
     * Rincian harga per penempatan untuk tampilan Admin/Dosen (komisi dan hak supplier).
     *
     * @return array<string, int>
     */
    public static function priceOf(Placement $placement, int $commissionBp): array
    {
        return $placement->pricing($commissionBp);
    }
}
