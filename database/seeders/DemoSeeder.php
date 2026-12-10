<?php

namespace Database\Seeders;

use App\Enums\PaymentMode;
use App\Enums\PlacementStatus;
use App\Enums\RecordStatus;
use App\Enums\Role;
use App\Enums\SupplierType;
use App\Enums\UserStatus;
use App\Models\Placement;
use App\Models\Product;
use App\Models\Showcase;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data demo mengikuti contoh PRD 5.3–5.4. Minggu pencairan terakhir yang sudah lewat cutoff Jumat
 * berisi penjualan contoh PRD 5.4 (Risoles 100, Es Teh 50 kulkas + 30 rak, Brownies 50), sehingga
 * setelah pembayarannya direkonsiliasi draf pencairannya sama dengan PRD 5.4. Minggu berjalan berisi
 * beberapa transaksi tambahan.
 */
class DemoSeeder extends Seeder
{
    public function run(StockService $stock, CheckoutService $checkout): void
    {
        if (Transaction::query()->exists()) {
            return;
        }

        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $kasir = User::query()->firstOrCreate(['username' => 'kasir'], [
            'name' => 'Nadia Putri',
            'email' => 'kasir@inkubasi-fst.test',
            'password' => 'password',
            'role' => Role::Kasir,
            'identity_number' => '2210012345',
            'active_until' => now()->addMonths(5)->endOfMonth()->toDateString(),
            'status' => UserStatus::Active,
        ]);

        $rak = Showcase::query()->where('code', 'RAK-UMUM')->firstOrFail();
        $kulkas = Showcase::query()->where('code', 'KULKAS')->firstOrFail();

        $suppliers = [
            'A' => $this->supplier('SUP-001', 'Dapur Bu Sari', SupplierType::External, null, 'BSI', '7140014821', 'Sari Wulandari'),
            'B' => $this->supplier('SUP-002', 'Segar Jaya', SupplierType::External, null, 'BRI', '0021013377', 'Rahmat Hidayat'),
            'C' => $this->supplier('SUP-003', 'Brownies Rina', SupplierType::Civitas, '2110098765', 'DANA', '081234567890', 'Rina Lestari'),
        ];

        $catalog = [
            ['PRD-001', 'Risoles', 'A', 7000, 'Makanan', [$rak]],
            ['PRD-002', 'Donat', 'A', 2500, 'Makanan', [$rak]],
            ['PRD-003', 'Es Teh Botol', 'B', 4000, 'Minuman', [$rak, $kulkas]],
            ['PRD-004', 'Brownies', 'C', 10000, 'Makanan', [$rak]],
            ['PRD-005', 'Air Mineral 600 ml', 'B', 3000, 'Minuman', [$rak, $kulkas]],
            ['PRD-006', 'Pisang Goreng', 'A', 2000, 'Makanan', [$rak]],
        ];

        $realNow = Carbon::now()->copy();
        $cutoff = $realNow->isFriday() ? $realNow->copy()->startOfDay() : $realNow->copy()->previous(Carbon::FRIDAY);
        $exampleStart = $cutoff->copy()->subDays(7);

        $placements = [];
        foreach ($catalog as [$code, $name, $supplierKey, $price, $category, $showcases]) {
            $product = Product::query()->create([
                'code' => $code,
                'name' => $name,
                'supplier_id' => $suppliers[$supplierKey]->id,
                'base_selling_price' => $price,
                'category' => $category,
                'status' => RecordStatus::Active,
                'created_by' => $admin->id,
            ]);
            foreach ($showcases as $showcase) {
                $placements[$code.'@'.$showcase->code] = $product->placements()->create([
                    'showcase_id' => $showcase->id,
                    'stock' => 0,
                    'starts_at' => $exampleStart->copy()->subDays(7),
                    'status' => PlacementStatus::Active,
                    'created_by' => $admin->id,
                ]);
            }
        }

        // Barang masuk di awal minggu contoh: cukup untuk minggu contoh dan minggu berjalan.
        $receivedQty = ['PRD-001@RAK-UMUM' => 160, 'PRD-003@KULKAS' => 80, 'PRD-003@RAK-UMUM' => 60, 'PRD-004@RAK-UMUM' => 80];
        Carbon::setTestNow($exampleStart->copy()->setTime(7, 30));
        foreach ($suppliers as $supplier) {
            $lines = collect($placements)
                ->filter(fn (Placement $p) => $p->product->supplier_id === $supplier->id)
                ->map(fn (Placement $p, string $key) => ['placement_id' => $p->id, 'qty' => $receivedQty[$key] ?? ($p->showcase->isCold() ? 24 : 60)])
                ->values()
                ->all();
            $stock->receive($supplier, $lines, $kasir, 'Titip mingguan');
        }

        // Minggu contoh PRD 5.4 (periode pencairan terakhir yang sudah lewat cutoff):
        // Risoles 100, Es Teh kulkas 50 + rak umum 30, Brownies 50, tersebar di 25 transaksi.
        for ($i = 0; $i < 25; $i++) {
            $basket = array_filter([
                ['PRD-001@RAK-UMUM', $i < 20 ? 5 : 0],
                ['PRD-003@KULKAS', 2],
                ['PRD-003@RAK-UMUM', $i < 15 ? 2 : 0],
                ['PRD-004@RAK-UMUM', 2],
            ], fn (array $line): bool => $line[1] > 0);
            $this->sell($checkout, $kasir, $placements, $basket, $exampleStart->copy()->addDays($i % 7)->setTime(9, 0)->addMinutes(($i * 37) % 480));
        }

        // Minggu berjalan (setelah cutoff): belum masuk pencairan mana pun.
        $baskets = [
            [['PRD-001@RAK-UMUM', 2], ['PRD-003@KULKAS', 1]],
            [['PRD-002@RAK-UMUM', 3]],
            [['PRD-004@RAK-UMUM', 1], ['PRD-005@KULKAS', 2]],
            [['PRD-003@RAK-UMUM', 2], ['PRD-006@RAK-UMUM', 2]],
            [['PRD-001@RAK-UMUM', 1], ['PRD-002@RAK-UMUM', 1], ['PRD-003@KULKAS', 1]],
        ];
        for ($day = $cutoff->copy(); $day->lte($realNow); $day->addDay()) {
            foreach ($baskets as $i => $basket) {
                $at = $day->copy()->setTime(9 + $i * 2, 10 + $i * 7);
                if ($at->gt($realNow)) {
                    continue;
                }
                $this->sell($checkout, $i === 4 ? $admin : $kasir, $placements, $basket, $at);
            }
        }

        Carbon::setTestNow();
    }

    /**
     * @param  array<string, Placement>  $placements
     * @param  array<int, array{0: string, 1: int}>  $basket
     */
    private function sell(CheckoutService $checkout, User $cashier, array $placements, array $basket, Carbon $at): void
    {
        Carbon::setTestNow($at);
        $items = array_values(array_map(fn (array $line): array => ['placement_id' => $placements[$line[0]]->id, 'qty' => $line[1]], $basket));
        $checkout->confirm($checkout->open($cashier, $items), $cashier, PaymentMode::Exact);
    }

    private function supplier(string $code, string $name, SupplierType $type, ?string $identity, string $bank, string $account, string $holder): Supplier
    {
        $supplier = Supplier::query()->create([
            'code' => $code,
            'name' => $name,
            'type' => $type,
            'identity_number' => $identity,
            'phone' => '0812'.random_int(10000000, 99999999),
            'status' => RecordStatus::Active,
        ]);
        $supplier->bankAccounts()->create([
            'bank_name' => $bank,
            'account_number' => $account,
            'account_holder' => $holder,
            'valid_from' => now()->subMonths(2),
        ]);

        return $supplier;
    }
}
