<?php

namespace App\Console\Commands;

use App\Models\BackupLog;
use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupCommand extends Command
{
    protected $signature = 'dermovive:backup {--scheduled : Mark as a scheduled backup} {--if-missed : Only run if no successful backup in the last 24 hours}';

    protected $description = 'Create a backup (database + uploaded files) and copy it to the external / cloud-sync folders';

    public function handle(BackupService $backups): int
    {
        if ($this->option('if-missed')) {
            $last = BackupLog::query()->where('status', 'success')->whereIn('type', ['manual', 'scheduled'])->latest('id')->first();
            if ($last && $last->created_at->gt(now()->subDay())) {
                return self::SUCCESS;
            }
        }

        $log = $backups->create($this->option('scheduled') ? 'scheduled' : 'manual');
        if ($log->status !== 'success') {
            $this->error('Backup failed: '.$log->message);

            return self::FAILURE;
        }
        $this->info('Backup created: '.$log->path.' ('.number_format($log->size / 1048576, 2).' MB)');
        foreach ($log->copies ?? [] as $copy) {
            $this->line('Copied to: '.$copy);
        }
        if ($log->message) {
            $this->warn($log->message);
        }

        return self::SUCCESS;
    }
}
