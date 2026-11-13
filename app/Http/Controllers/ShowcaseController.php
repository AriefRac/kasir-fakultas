<?php

namespace App\Http\Controllers;

use App\Enums\PlacementStatus;
use App\Enums\RecordStatus;
use App\Enums\ShowcaseType;
use App\Models\Showcase;
use App\Models\ShowcaseOwner;
use App\Services\AuditLogger;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Showcase: Rak Umum dan Kulkas milik pengelola (SCR-06, FR-MD-04). Lemari pihak lain ditunda.
 */
class ShowcaseController extends Controller
{
    public function __construct(private AuditLogger $audit, private Settings $settings) {}

    public function index(): View
    {
        Gate::authorize('view-master-data');

        $showcases = Showcase::query()
            ->with('owner')
            ->withCount(['placements as active_placements_count' => fn ($q) => $q->where('status', PlacementStatus::Active)])
            ->withSum(['placements as total_stock' => fn ($q) => $q->where('status', PlacementStatus::Active)], 'stock')
            ->orderBy('id')
            ->get();

        return view('showcases.index', ['showcases' => $showcases]);
    }

    public function create(): View
    {
        Gate::authorize('manage-showcases');

        return view('showcases.form', [
            'showcase' => new Showcase(['type' => ShowcaseType::Fridge, 'cold_fee' => $this->settings->int('default_cold_fee'), 'status' => RecordStatus::Active]),
            'defaultColdFee' => $this->settings->int('default_cold_fee'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-showcases');
        $data = $this->validated($request);

        $showcase = Showcase::query()->create([
            ...$data,
            'owner_id' => ShowcaseOwner::manager()->id,
            'status' => RecordStatus::Active,
        ]);
        $this->audit->log('showcase.created', $showcase, null, $showcase->only(['code', 'name', 'type', 'cold_fee']));

        return redirect()->route('showcases.index')->with('status', 'Showcase '.$showcase->name.' ditambahkan.');
    }

    public function edit(Showcase $showcase): View
    {
        Gate::authorize('manage-showcases');

        return view('showcases.form', ['showcase' => $showcase, 'defaultColdFee' => $this->settings->int('default_cold_fee')]);
    }

    public function update(Request $request, Showcase $showcase): RedirectResponse
    {
        Gate::authorize('manage-showcases');
        $data = $this->validated($request, $showcase);

        if (($data['status'] ?? null) === RecordStatus::Inactive->value && $showcase->status === RecordStatus::Active) {
            $active = $showcase->activePlacements()->count();
            $stock = (int) $showcase->activePlacements()->sum('stock');
            if ($active > 0 || $stock !== 0) {
                throw ValidationException::withMessages(['status' => "Showcase tidak bisa dinonaktifkan: masih ada {$active} penempatan aktif dan stok {$stock}."]);
            }
        }

        $showcase->fill($data);
        if ($showcase->isDirty('cold_fee')) {
            $this->audit->log('showcase.cold_fee_changed', $showcase, ['cold_fee' => $showcase->getOriginal('cold_fee')], ['cold_fee' => $showcase->cold_fee]);
        }
        $this->audit->logChanges('showcase.updated', $showcase, ['code', 'name', 'location', 'capacity', 'status']);
        $showcase->save();

        return redirect()->route('showcases.index')->with('status', 'Showcase diperbarui. Biaya showcase baru berlaku untuk penjualan berikutnya.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Showcase $showcase = null): array
    {
        return $request->validate([
            'code' => ['required', 'alpha_dash', 'max:30', Rule::unique('showcases', 'code')->ignore($showcase?->id)],
            'name' => ['required', 'string', 'max:255'],
            'type' => [$showcase ? 'nullable' : 'required', Rule::in([ShowcaseType::GeneralShelf->value, ShowcaseType::Fridge->value])],
            'location' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'cold_fee' => ['required', 'integer', 'min:0', 'max:1000000'],
            'status' => [$showcase ? 'required' : 'nullable', Rule::enum(RecordStatus::class)],
        ], [], ['code' => 'kode', 'name' => 'nama', 'type' => 'jenis', 'location' => 'lokasi', 'capacity' => 'kapasitas', 'cold_fee' => 'biaya showcase']);
    }
}
