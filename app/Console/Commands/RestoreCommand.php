<?php

namespace App\Console\Commands;

use App\Models\BackupLog;
use App\Services\BackupService;
use Illuminate\Console\Command;

class RestoreCommand extends Command
{
    protected $signature = 'dermovive:restore {file : Path to the backup .zip} {--password= : Archive password if encrypted} {--force : Skip the confirmation}';

    protected $description = 'Restore a backup archive (takes a safety backup first, uses maintenance mode)';

    public function handle(BackupService $backups): int
    {
        $file = $this->argument('file');
        $this->warn('ALL CURRENT DATA WILL BE REPLACED by the content of '.basename($file).'.');
        $this->line('A safety backup of the current data is created first.');
        if (! $this->option('force') && ! $this->confirm('Type "yes" to continue', false)) {
            return self::FAILURE;
        }
        $known = BackupLog::query()->where('filename', basename($file))->where('status', 'success')->value('checksum');
        try {
            $backups->restore($file, $this->option('password') ?: null, $known);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info('Restore completed.');

        return self::SUCCESS;
    }
}
