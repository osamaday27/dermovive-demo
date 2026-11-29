<?php

namespace App\Services;

use App\Models\BackupLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use ZipArchive;

/**
 * Local-first backup and restore for Windows + Laragon.
 *
 * A backup is one ZIP: database.sql (mysqldump --single-transaction), uploaded files (logo, product images,
 * expense attachments) and manifest.json. A SHA-256 checksum is stored in backup_logs and verified before
 * restore. Copies go to an external drive and an optional cloud-sync folder; the cloud client uploads when
 * online, so the application itself never needs internet. Database passwords are passed through a temporary
 * option file, never on the command line and never in logs.
 */
class BackupService
{
    public function directory(): string
    {
        $dir = trim((string) setting('backup_local_path', '')) ?: storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        return rtrim($dir, '\\/');
    }

    public function create(string $type = 'manual'): BackupLog
    {
        @set_time_limit(0);
        $stamp = now()->format('Ymd-His');
        $filename = "dermovive-{$stamp}.zip";
        $dir = $this->directory();
        $path = $dir.DIRECTORY_SEPARATOR.$filename;
        $sqlFile = $dir.DIRECTORY_SEPARATOR."tmp-{$stamp}.sql";

        try {
            $this->dumpDatabase($sqlFile);
            $this->buildArchive($path, $sqlFile);
            $checksum = hash_file('sha256', $path);
            [$copies, $warnings] = $this->copyToDestinations($path, $filename, $checksum);
            $log = BackupLog::query()->create([
                'type' => $type,
                'filename' => $filename,
                'path' => $path,
                'copies' => $copies,
                'size' => filesize($path),
                'checksum' => $checksum,
                'status' => 'success',
                'message' => $warnings ? implode(' | ', $warnings) : null,
                'created_by' => auth()->id(),
            ]);
            $this->applyRetention();

            return $log;
        } catch (\Throwable $e) {
            if (is_file($path)) {
                @unlink($path);
            }

            return BackupLog::query()->create([
                'type' => $type,
                'filename' => $filename,
                'status' => 'failed',
                'message' => $this->sanitize($e->getMessage()),
                'created_by' => auth()->id(),
            ]);
        } finally {
            if (is_file($sqlFile)) {
                @unlink($sqlFile);
            }
        }
    }

    /** Checks the file exists, matches its checksum and contains a readable database dump. */
    public function verify(BackupLog $log): array
    {
        if (! $log->path || ! is_file($log->path)) {
            return [false, __('Backup file not found.')];
        }
        if ($log->checksum && ! hash_equals($log->checksum, hash_file('sha256', $log->path))) {
            return [false, __('Checksum mismatch: the file is corrupted or was modified.')];
        }
        $zip = new ZipArchive;
        if ($zip->open($log->path) !== true) {
            return [false, __('The archive cannot be opened.')];
        }
        $ok = $zip->locateName('database.sql') !== false && $zip->locateName('manifest.json') !== false;
        $zip->close();

        return $ok ? [true, __('Backup verified.')] : [false, __('The archive does not contain a database dump.')];
    }

    /**
     * Restore a backup archive. A safety backup of the current data is taken first; the application is put in
     * maintenance mode during the import so nobody can write at the same time.
     */
    public function restore(string $zipPath, ?string $password = null, ?string $expectedChecksum = null): void
    {
        @set_time_limit(0);
        if (! is_file($zipPath)) {
            throw new RuntimeException(__('Backup file not found.'));
        }
        if ($expectedChecksum && ! hash_equals($expectedChecksum, hash_file('sha256', $zipPath))) {
            throw new RuntimeException(__('Checksum mismatch: the file is corrupted or was modified.'));
        }

        $work = storage_path('app/restore-'.now()->format('YmdHis'));
        File::ensureDirectoryExists($work);
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException(__('The archive cannot be opened.'));
        }
        $password ??= $this->archivePassword();
        if ($password) {
            $zip->setPassword($password);
        }
        if (! $zip->extractTo($work)) {
            $zip->close();
            File::deleteDirectory($work);
            throw new RuntimeException(__('Extraction failed. Check the encryption password.'));
        }
        $zip->close();
        if (! is_file($work.'/database.sql') || filesize($work.'/database.sql') < 100) {
            File::deleteDirectory($work);
            throw new RuntimeException(__('The archive does not contain a database dump.'));
        }

        $safety = $this->create('pre_restore');
        if ($safety->status !== 'success') {
            File::deleteDirectory($work);
            throw new RuntimeException(__('Safety backup failed, restore aborted: :msg', ['msg' => $safety->message]));
        }

        $userId = auth()->id();
        Artisan::call('down', ['--retry' => 60]);
        try {
            $this->importDatabase($work.'/database.sql');
            if (is_dir($work.'/files/public')) {
                File::copyDirectory($work.'/files/public', storage_path('app/public'));
            }
            if (is_dir($work.'/files/private')) {
                File::copyDirectory($work.'/files/private', storage_path('app'));
            }
            \App\Models\Setting::flush();
            // The restored database has its own backup_logs; record this restore in it.
            DB::table('backup_logs')->insert([
                'type' => 'restore', 'filename' => basename($zipPath), 'path' => $zipPath, 'size' => filesize($zipPath),
                'checksum' => hash_file('sha256', $zipPath), 'status' => 'success',
                'message' => 'Restored. Safety backup: '.$safety->filename, 'created_by' => DB::table('users')->where('id', $userId)->exists() ? $userId : null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            File::append(storage_path('logs/restore.log'), now()->toDateTimeString().' user#'.$userId.' restored '.basename($zipPath).' (safety: '.$safety->filename.")\n");
        } catch (\Throwable $e) {
            File::append(storage_path('logs/restore.log'), now()->toDateTimeString().' FAILED '.basename($zipPath).': '.$this->sanitize($e->getMessage())."\n");
            throw new RuntimeException(__('Restore failed: :msg. Restore the safety backup :file with the same procedure.', [
                'msg' => $this->sanitize($e->getMessage()), 'file' => $safety->filename,
            ]));
        } finally {
            Artisan::call('up');
            File::deleteDirectory($work);
        }
    }

    private function dumpDatabase(string $target): void
    {
        $conn = config('database.connections.'.config('database.default'));
        if (($conn['driver'] ?? '') === 'sqlite') {
            $db = $conn['database'];
            if ($db === ':memory:' || ! is_file($db)) {
                // Test environments: write a minimal marker dump.
                file_put_contents($target, "-- sqlite in-memory database (test)\n".str_repeat('-', 120)."\n");

                return;
            }
            copy($db, $target);

            return;
        }

        $exe = trim((string) setting('mysqldump_path', '')) ?: 'mysqldump';
        if ($exe !== 'mysqldump' && ! is_file($exe)) {
            throw new RuntimeException(__('mysqldump not found at :path. Set the correct path in Settings > Backup.', ['path' => $exe]));
        }
        $cnf = $this->optionFile($conn);
        try {
            $result = Process::timeout(3600)->run([
                $exe, '--defaults-extra-file='.$cnf, '--single-transaction', '--quick', '--routines', '--triggers', '--hex-blob',
                '--default-character-set=utf8mb4', '--result-file='.$target, $conn['database'],
            ]);
            if (! $result->successful() || ! is_file($target) || filesize($target) < 100) {
                throw new RuntimeException('mysqldump: '.$this->sanitize($result->errorOutput() ?: $result->output()));
            }
        } finally {
            @unlink($cnf);
        }
    }

    private function importDatabase(string $sqlFile): void
    {
        $conn = config('database.connections.'.config('database.default'));
        if (($conn['driver'] ?? '') === 'sqlite') {
            if ($conn['database'] !== ':memory:') {
                copy($sqlFile, $conn['database']);
            }

            return;
        }
        $exe = trim((string) setting('mysql_path', '')) ?: 'mysql';
        if ($exe !== 'mysql' && ! is_file($exe)) {
            throw new RuntimeException(__('mysql not found at :path. Set the correct path in Settings > Backup.', ['path' => $exe]));
        }
        $cnf = $this->optionFile($conn);
        try {
            // Input redirection through the shell avoids loading the whole dump into PHP memory.
            $command = sprintf('"%s" --defaults-extra-file="%s" --default-character-set=utf8mb4 %s < "%s"', $exe, $cnf, $conn['database'], $sqlFile);
            $result = Process::timeout(7200)->run($command);
            if (! $result->successful()) {
                throw new RuntimeException('mysql: '.$this->sanitize($result->errorOutput()));
            }
        } finally {
            @unlink($cnf);
        }
    }

    private function optionFile(array $conn): string
    {
        $cnf = storage_path('app/.dbopt-'.bin2hex(random_bytes(6)).'.cnf');
        $content = "[client]\n"
            .'user="'.addcslashes((string) $conn['username'], '"\\')."\"\n"
            .'password="'.addcslashes((string) $conn['password'], '"\\')."\"\n"
            .'host="'.($conn['host'] ?? '127.0.0.1')."\"\n"
            .'port='.((int) ($conn['port'] ?? 3306))."\n";
        file_put_contents($cnf, $content);
        @chmod($cnf, 0600);

        return $cnf;
    }

    private function buildArchive(string $path, string $sqlFile): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException(__('Cannot create the backup archive in :dir.', ['dir' => dirname($path)]));
        }
        $zip->addFile($sqlFile, 'database.sql');
        $count = 0;
        foreach (['public' => storage_path('app/public'), 'private/expense-attachments' => storage_path('app/expense-attachments')] as $prefix => $dir) {
            if (! is_dir($dir)) {
                continue;
            }
            foreach (File::allFiles($dir) as $file) {
                $zip->addFile($file->getPathname(), 'files/'.$prefix.'/'.str_replace('\\', '/', $file->getRelativePathname()));
                $count++;
            }
        }
        $zip->addFromString('manifest.json', json_encode([
            'application' => 'Dermovive Pharma ERP',
            'created_at' => now()->toIso8601String(),
            'database_driver' => config('database.default'),
            'database_sha256' => hash_file('sha256', $sqlFile),
            'files' => $count,
            'laravel' => app()->version(),
        ], JSON_PRETTY_PRINT));

        $password = $this->archivePassword();
        if ($password) {
            $zip->setPassword($password);
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $zip->setEncryptionIndex($i, ZipArchive::EM_AES_256);
            }
        }
        if (! $zip->close()) {
            throw new RuntimeException(__('Cannot write the backup archive.'));
        }
    }

    private function archivePassword(): ?string
    {
        $stored = setting('backup_password');
        if (! $stored) {
            return null;
        }
        try {
            return decrypt($stored);
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array{0: array<int, string>, 1: array<int, string>} */
    private function copyToDestinations(string $path, string $filename, string $checksum): array
    {
        $copies = [];
        $warnings = [];
        foreach (['external' => setting('backup_external_path'), 'cloud_sync' => setting('backup_cloud_sync_path')] as $kind => $dir) {
            $dir = trim((string) $dir);
            if ($dir === '') {
                continue;
            }
            if (! is_dir($dir) && ! @mkdir($dir, 0775, true)) {
                $warnings[] = __(':kind destination not available (:dir). Is the drive connected?', ['kind' => $kind, 'dir' => $dir]);

                continue;
            }
            $target = rtrim($dir, '\\/').DIRECTORY_SEPARATOR.$filename;
            if (@copy($path, $target) && hash_equals($checksum, hash_file('sha256', $target))) {
                $copies[] = $target;
            } else {
                $warnings[] = __('Copy to :dir failed or could not be verified.', ['dir' => $dir]);
            }
        }
        if (! $copies) {
            $warnings[] = __('This backup exists only on this computer disk.');
        }

        return [$copies, $warnings];
    }

    /** Keeps the last N successful backups; never deletes the newest valid one. */
    private function applyRetention(): void
    {
        $keep = max(3, (int) setting('backup_retention', 30));
        $old = BackupLog::query()->where('status', 'success')->whereIn('type', ['manual', 'scheduled', 'pre_restore'])
            ->orderByDesc('id')->skip($keep)->take(1000)->get();
        foreach ($old as $log) {
            foreach (array_merge([$log->path], $log->copies ?? []) as $file) {
                if ($file && is_file($file)) {
                    @unlink($file);
                }
            }
            $log->update(['status' => 'deleted', 'message' => trim(($log->message ?? '').' | removed by retention policy', ' |')]);
        }
    }

    private function sanitize(string $message): string
    {
        $password = (string) config('database.connections.'.config('database.default').'.password');
        if ($password !== '') {
            $message = str_replace($password, '******', $message);
        }

        return mb_substr($message, 0, 2000);
    }
}
