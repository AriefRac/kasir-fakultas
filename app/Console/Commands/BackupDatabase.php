<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Backup database harian dengan retensi minimal 30 hari (NFR-06).
 */
class BackupDatabase extends Command
{
    protected $signature = 'backup:database {--keep=30 : Jumlah hari backup disimpan}';

    protected $description = 'Backup database ke storage/app/backups';

    public function handle(): int
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);
        $connection = config('database.default');
        $config = config("database.connections.$connection");
        $stamp = now()->format('Ymd_His');

        if ($config['driver'] === 'sqlite') {
            $target = "$dir/db_$stamp.sqlite";
            File::copy($config['database'], $target);
        } else {
            $target = "$dir/db_$stamp.sql";
            $binary = (string) config('database.connections.mysql.dump_binary', 'mysqldump');
            $result = Process::env(['MYSQL_PWD' => (string) $config['password']])->run([
                $binary, '--single-transaction', '--routines', '-h', (string) $config['host'], '-P', (string) $config['port'],
                '-u', (string) $config['username'], '--result-file='.$target, (string) $config['database'],
            ]);
            if ($result->failed()) {
                $this->error('Backup gagal: '.$result->errorOutput());

                return self::FAILURE;
            }
        }

        $keep = (int) $this->option('keep');
        foreach (File::files($dir) as $file) {
            if ($file->getMTime() < now()->subDays($keep)->getTimestamp()) {
                File::delete($file->getPathname());
            }
        }

        $this->info('Backup tersimpan: '.$target);

        return self::SUCCESS;
    }
}
