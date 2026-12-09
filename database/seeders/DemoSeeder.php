<?php

namespace Database\Seeders;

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
 * Data demo mengikuti contoh PRD 5.3–5.4: Risoles, Donat, Es Teh Botol (Rak Umum & Kulkas), Brownies,
 * plus beberapa transaksi beberapa hari terakhir.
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
            ['PRD-001', 'Risoles', 'A', 5000, 'Makanan', [$rak]],
            ['PRD-002', 'Donat', 'A', 2500, 'Makanan', [$rak]],
            ['PRD-003', 'Es Teh Botol', 'B', 4000, 'Minuman', [$rak, $kulkas]],
            ['PRD-004', 'Brownies', 'C', 8000, 'Makanan', [$rak]],
            ['PRD-005', 'Air Mineral 600 ml', 'B', 3000, 'Minuman', [$rak, $kulkas]],
            ['PRD-006', 'Pisang Goreng', 'A', 2000, 'Makanan', [$rak]],
        ];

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
                    'starts_at' => now()->subDays(14),
                    'status' => PlacementStatus::Active,
                    'created_by' => $admin->id,
                ]);
            }
        }

        $realNow = Carbon::now()->copy();

        // Barang masuk seminggu lalu.
        Carbon::setTestNow($realNow->copy()->subDays(8)->setTime(8, 0));
        foreach ($suppliers as $supplier) {
            $lines = collect($placements)
                ->filter(fn (Placement $p) => $p->product->supplier_id === $supplier->id)
                ->map(fn (Placement $p) => ['placement_id' => $p->id, 'qty' => $p->showcase->isCold() ? 24 : 60])
                ->values()
                ->all();
            $stock->receive($supplier, $lines, $kasir, 'Titip mingguan');
        }

        // Transaksi beberapa hari terakhir.
        $reference = 482100;
        $baskets = [
            [['PRD-001@RAK-UMUM', 2], ['PRD-003@KULKAS', 1]],
            [['PRD-002@RAK-UMUM', 3]],
            [['PRD-004@RAK-UMUM', 1], ['PRD-005@KULKAS', 2]],
            [['PRD-003@RAK-UMUM', 2], ['PRD-006@RAK-UMUM', 2]],
            [['PRD-001@RAK-UMUM', 1], ['PRD-002@RAK-UMUM', 1], ['PRD-003@KULKAS', 1]],
        ];
        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            foreach ($baskets as $i => $basket) {
                if (($daysAgo + $i) % 3 === 0 && $daysAgo > 0) {
                    continue;
                }
                $cashier = $i === 4 ? $admin : $kasir;
                $at = $realNow->copy()->subDays($daysAgo)->setTime(9 + $i * 2, 10 + $i * 7);
                if ($at->gt($realNow)) {
                    continue;
                }
                Carbon::setTestNow($at);
                $items = array_map(fn ($line) => ['placement_id' => $placements[$line[0]]->id, 'qty' => $line[1]], $basket);
                $open = $checkout->open($cashier, $items);
                $checkout->confirm($open, $cashier, [['amount' => $open->total, 'reference_number' => (string) ($reference++)]]);
            }
        }

        Carbon::setTestNow();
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
