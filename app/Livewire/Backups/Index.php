<?php

namespace App\Livewire\Backups;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\BackupLog;
use App\Services\AuditService;
use App\Services\BackupService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Index extends Component
{
    use InteractsWithUi, WithFileUploads, WithPagination;

    public bool $showRestore = false;

    public ?int $restoreId = null;

    public $restoreUpload = null;

    public string $restorePassword = '';

    public string $confirmText = '';

    public function mount(): void
    {
        Gate::authorize('backups.manage');
    }

    public function backupNow(BackupService $backups): void
    {
        Gate::authorize('backups.manage');
        $log = $backups->create('manual');
        AuditService::log('backup.created', $log, null, ['status' => $log->status]);
        $log->status === 'success'
            ? $this->notify(__('Backup created.').($log->message ? ' '.$log->message : ''), $log->copies ? 'success' : 'warning')
            : $this->notify(__('Backup failed').': '.$log->message, 'error');
    }

    public function verify(int $id, BackupService $backups): void
    {
        [$ok, $message] = $backups->verify(BackupLog::query()->findOrFail($id));
        $this->notify($message, $ok ? 'success' : 'error');
    }

    public function askRestore(?int $id = null): void
    {
        Gate::authorize('backups.manage');
        abort_unless(auth()->user()->isAdmin(), 403);
        $this->restoreId = $id;
        $this->restoreUpload = null;
        $this->restorePassword = '';
        $this->confirmText = '';
        $this->showRestore = true;
    }

    public function restore(BackupService $backups)
    {
        Gate::authorize('backups.manage');
        abort_unless(auth()->user()->isAdmin(), 403);
        $this->validate([
            'confirmText' => ['required', 'in:RESTORE'],
            'restoreUpload' => $this->restoreId ? 'nullable' : 'required|file|max:2097152',
        ], ['confirmText.in' => __('Type RESTORE in capital letters to confirm.')]);

        $log = $this->restoreId ? BackupLog::query()->findOrFail($this->restoreId) : null;
        $path = $log ? $log->path : $this->restoreUpload->getRealPath();
        $checksum = $log?->checksum;
        AuditService::log('backup.restore_started', $log, null, ['file' => $log?->filename ?? $this->restoreUpload?->getClientOriginalName()]);

        try {
            $backups->restore($path, $this->restorePassword ?: null, $checksum);
        } catch (\Throwable $e) {
            $this->notify($e->getMessage(), 'error');

            return null;
        }
        session()->flash('success', __('Restore completed. Please sign in again if asked.'));

        return redirect()->route('backups.index');
    }

    public function render()
    {
        $last = BackupLog::query()->where('status', 'success')->whereIn('type', ['manual', 'scheduled'])->latest('id')->first();

        return view('livewire.backups.index', [
            'logs' => BackupLog::query()->with('user:id,name')->latest('id')->paginate(25),
            'last' => $last,
            'external' => (string) setting('backup_external_path', ''),
            'cloud' => (string) setting('backup_cloud_sync_path', ''),
            'dir' => app(BackupService::class)->directory(),
        ])->title(__('Backup & Restore'));
    }
}
