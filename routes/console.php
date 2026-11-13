<?php

use Illuminate\Support\Facades\Schedule;

/*
| Laravel Scheduler (cron setiap menit, PRD bagian 10).
| payout:generate idempoten: dijalankan tiap jam menit ke-5, draf dibuat sekali setelah cutoff
| (default Jumat 00.00 → draf terbentuk Jumat 00.05 WIB).
*/
Schedule::command('payout:generate')->hourlyAt(5)->withoutOverlapping();
Schedule::command('accounts:deactivate-expired')->dailyAt('00:01');
Schedule::command('backup:database')->dailyAt('02:00');
