<?php

namespace App\Http\Controllers;

use App\Enums\RecordStatus;
use App\Enums\SupplierType;
use App\Models\Supplier;
use App\Services\AuditLogger;
use App\Support\Codes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;

/**
 * Supplier (SCR-04, FR-MD-01, FR-MD-09). Dosen boleh menambah, tidak boleh mengubah.
 */
class SupplierController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        Gate::authorize('view-master-data');

        $suppliers = Supplier::query()
            ->with('bankAccount')
            ->withCount('products')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->string('q').'%')
                ->orWhere('code', 'like', '%'.$request->string('q').'%')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('suppliers.index', ['suppliers' => $suppliers]);
    }

    public function create(): View
    {
        Gate::authorize('create-master-data');

        return view('suppliers.form', ['supplier' => new Supplier(['type' => SupplierType::External, 'status' => RecordStatus::Active])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create-master-data');
        $data = $this->validated($request);

        $supplier = DB::transaction(function () use ($data, $request): Supplier {
            $supplier = Supplier::query()->create([
                'code' => Codes::next('suppliers', 'SUP-'),
                'name' => $data['name'],
                'type' => $data['type'],
                'identity_number' => $data['identity_number'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'status' => RecordStatus::Active,
                'created_by' => $request->user()->id,
            ]);
            if (! empty($data['account_number'])) {
                $supplier->bankAccounts()->create([
                    'bank_name' => $data['bank_name'],
                    'account_number' => $data['account_number'],
                    'account_holder' => $data['account_holder'],
                    'valid_from' => now(),
                    'created_by' => $request->user()->id,
                ]);
            }
            $this->audit->log('supplier.created', $supplier, null, [
                ...$supplier->only(['code', 'name', 'type', 'identity_number']),
                'by_dosen' => $request->user()->isDosen(),
            ]);

            return $supplier;
        });

        return redirect()->route('suppliers.show', $supplier)->with('status', 'Supplier '.$supplier->name.' ditambahkan.');
    }

    public function show(Supplier $supplier): View
    {
        Gate::authorize('view-master-data');
        $supplier->load(['bankAccounts', 'products.activePlacements.showcase', 'creator']);

        return view('suppliers.show', ['supplier' => $supplier]);
    }

    public function edit(Supplier $supplier): View
    {
        Gate::authorize('manage-master-data');
        $supplier->load('bankAccount');

        return view('suppliers.form', ['supplier' => $supplier]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        Gate::authorize('manage-master-data');
        $data = $this->validated($request, $supplier);

        DB::transaction(function () use ($supplier, $data, $request): void {
            $supplier->fill([
                'name' => $data['name'],
                'type' => $data['type'],
                'identity_number' => $data['identity_number'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'status' => $data['status'] ?? $supplier->status,
            ]);
            $this->audit->logChanges('supplier.updated', $supplier);
            $supplier->save();

            $current = $supplier->bankAccount;
            $changed = ! empty($data['account_number']) && (
                $current === null
                || $current->account_number !== $data['account_number']
                || $current->bank_name !== $data['bank_name']
                || $current->account_holder !== $data['account_holder']
            );
            if ($changed) {
                $current?->update(['valid_to' => now()]);
                $supplier->bankAccounts()->create([
                    'bank_name' => $data['bank_name'],
                    'account_number' => $data['account_number'],
                    'account_holder' => $data['account_holder'],
                    'valid_from' => now(),
                    'created_by' => $request->user()->id,
                ]);
                $this->audit->log('supplier.bank_changed', $supplier,
                    $current?->only(['bank_name', 'account_number', 'account_holder']),
                    ['bank_name' => $data['bank_name'], 'account_number' => $data['account_number'], 'account_holder' => $data['account_holder']]);
            }
        });

        return redirect()->route('suppliers.show', $supplier)->with('status', 'Data supplier diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Supplier $supplier = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', new Enum(SupplierType::class)],
            'identity_number' => [Rule::requiredIf($request->input('type') === 'civitas'), 'nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'bank_name' => ['required_with:account_number', 'nullable', 'string', 'max:60'],
            'account_number' => ['nullable', 'string', 'max:40'],
            'account_holder' => ['required_with:account_number', 'nullable', 'string', 'max:255'],
            'status' => [$supplier ? 'required' : 'nullable', new Enum(RecordStatus::class)],
        ], [
            'identity_number.required' => 'Nomor identitas (NIM/NIDN/NIP) wajib untuk supplier civitas.',
        ], [
            'name' => 'nama', 'type' => 'jenis', 'bank_name' => 'bank/e-wallet', 'account_number' => 'nomor rekening', 'account_holder' => 'atas nama',
        ]);
    }
}
