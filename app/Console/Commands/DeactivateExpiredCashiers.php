<?php

namespace App\Console\Commands;

use App\Services\AccountService;
use Illuminate\Console\Command;

/**
 * Job harian: kasir yang masa aktifnya lewat dinonaktifkan (FR-AUTH-03).
 */
class DeactivateExpiredCashiers extends Command
{
    protected $signature = 'accounts:deactivate-expired';

    protected $description = 'Nonaktifkan akun kasir yang masa aktifnya sudah lewat';

    public function handle(AccountService $accounts): int
    {
        $count = $accounts->deactivateExpired();
        $this->info("{$count} akun kasir dinonaktifkan.");

        return self::SUCCESS;
    }
}
