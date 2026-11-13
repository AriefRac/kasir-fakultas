<?php

namespace App\Console\Commands;

use App\Services\PayoutService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Job Jumat 00.05 WIB: draf PCR-YYYYMMDD untuk periode yang baru berakhir (FR-PCR-02). Aman diulang.
 */
class GeneratePayoutDraft extends Command
{
    protected $signature = 'payout:generate {--date= : Anggap sekarang tanggal ini (Y-m-d H:i)} {--recalculate : Hitung ulang draf yang sudah ada}';

    protected $description = 'Buat draf pencairan untuk periode yang baru berakhir';

    public function handle(PayoutService $payouts): int
    {
        $now = $this->option('date') ? Carbon::parse((string) $this->option('date')) : now();
        $period = $payouts->generate($now, null, (bool) $this->option('recalculate'));

        $this->info(($period->wasRecentlyCreated ? 'Dibuat' : 'Sudah ada').": {$period->code} ({$period->status->label()})");

        return self::SUCCESS;
    }
}
