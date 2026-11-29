<?php

use Illuminate\Support\Facades\Schedule;

/*
 * Windows Task Scheduler runs "php artisan schedule:run" every minute (see docs/INSTALLATION.md).
 * The backup time is read from Settings > Backup.
 */
try {
    $enabled = setting('backup_enabled', '1') === '1';
    $time = setting('backup_time', '20:00');
} catch (\Throwable) {
    $enabled = false;
    $time = '20:00';
}

if ($enabled) {
    Schedule::command('dermovive:backup --scheduled')->dailyAt(preg_match('/^\d{2}:\d{2}$/', (string) $time) ? $time : '20:00')
        ->withoutOverlapping();
}

// If the computer was off at backup time, take the missed backup at the next start (checked hourly).
Schedule::command('dermovive:backup --scheduled --if-missed')->hourly()->withoutOverlapping();
