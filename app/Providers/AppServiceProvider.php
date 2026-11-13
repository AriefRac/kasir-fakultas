<?php

namespace App\Providers;

use App\Enums\PayoutPeriodStatus;
use App\Enums\RefundStatus;
use App\Models\Placement;
use App\Models\Product;
use App\Models\Refund;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Settings;
use App\Services\StockService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Settings::class);
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('partials.pagination');
        $this->defineGates();
    }

    /**
     * Otorisasi di sisi server (NFR-01, PLAN §5). Admin tidak pernah lolos aksi persetujuan Dosen.
     */
    private function defineGates(): void
    {
        // Akun
        Gate::define('manage-users', fn (User $u): bool => $u->isAdmin());
        Gate::define('approve-dosen', fn (User $u, User $candidate): bool => $u->isDosen() && $candidate->isDosen() && $u->id !== $candidate->id);

        // Master data
        Gate::define('manage-master-data', fn (User $u): bool => $u->isAdmin());
        Gate::define('create-master-data', fn (User $u): bool => $u->isAdmin() || $u->isDosen());
        Gate::define('view-master-data', fn (User $u): bool => $u->isAdmin() || $u->isDosen());
        Gate::define('create-placement-for', function (User $u, Supplier|Product|Placement $subject): bool {
            if ($u->isAdmin()) {
                return true;
            }
            if (! $u->isDosen()) {
                return false;
            }
            $supplier = match (true) {
                $subject instanceof Supplier => $subject,
                $subject instanceof Product => $subject->supplier,
                default => $subject->product->supplier,
            };

            return ! $u->isSameIdentityAs($supplier->identity_number);
        });
        Gate::define('view-cost', fn (User $u): bool => $u->isAdmin() || $u->isDosen());
        Gate::define('manage-showcases', fn (User $u): bool => $u->isAdmin());

        // Stok
        Gate::define('record-stock', fn (User $u): bool => $u->isAdmin() || $u->isKasir());
        Gate::define('view-stock', fn (User $u): bool => $u->isAdmin() || $u->isKasir() || $u->isDosen());
        Gate::define('verify-stock', fn (User $u): bool => $u->isAdmin());
        Gate::define('decide-opname', fn (User $u, StockOpname $opname): bool => app(StockService::class)->canDecideOpname($u, $opname));

        // POS & transaksi
        Gate::define('use-pos', fn (User $u): bool => $u->isAdmin() || $u->isKasir());
        Gate::define('approve-duplicate-reference', fn (User $u): bool => $u->isAdmin());
        Gate::define('view-transaction', fn (User $u, Transaction $t): bool => $u->isAdmin() || $u->isDosen() || ($u->isKasir() && $t->cashier_id === $u->id));
        Gate::define('view-cashier-recap', fn (User $u): bool => $u->isAdmin() || $u->isDosen());

        // Refund
        Gate::define('request-refund', fn (User $u, Transaction $t): bool => $u->isAdmin() || ($u->isKasir() && $t->cashier_id === $u->id));
        Gate::define('decide-refund', fn (User $u, ?Refund $r = null): bool => $u->isDosen() && ($r === null || $r->status === RefundStatus::Requested));
        Gate::define('pay-refund', fn (User $u): bool => $u->isAdmin());

        // Keuangan
        Gate::define('view-finance', fn (User $u): bool => $u->isAdmin() || $u->isDosen());
        Gate::define('reconcile', fn (User $u): bool => $u->isAdmin());
        Gate::define('propose-unfunded', fn (User $u): bool => $u->isAdmin());
        Gate::define('manage-payouts', fn (User $u): bool => $u->isAdmin());
        Gate::define('decide', fn (User $u): bool => $u->isDosen());
        Gate::define('decide-payout', fn (User $u, $period): bool => $u->isDosen() && $period->status === PayoutPeriodStatus::Submitted);

        // Sistem
        Gate::define('manage-settings', fn (User $u): bool => $u->isAdmin());
        Gate::define('view-settings', fn (User $u): bool => $u->isAdmin() || $u->isDosen());
        Gate::define('view-audit', fn (User $u): bool => $u->isAdmin() || $u->isDosen());
        Gate::define('view-report', function (User $u, string $code): bool {
            if ($u->isAdmin() || $u->isDosen()) {
                return true;
            }

            return $u->isKasir() && $code === 'LAP-01';
        });
    }
}
