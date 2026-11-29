<div class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="kpi">
            <span class="kpi-label">{{ __('Last successful backup') }}</span>
            <span class="kpi-value text-base">{{ $last?->created_at?->format('d/m/Y H:i') ?? __('Never') }}</span>
            @if (! $last || $last->created_at->lt(now()->subDay()))<span class="badge-danger self-start">{{ __('Older than 24 hours') }}</span>@endif
        </div>
        <div class="kpi">
            <span class="kpi-label">{{ __('Destinations') }}</span>
            <span class="text-xs num" dir="ltr">{{ $dir }}</span>
            <span class="text-xs num {{ $external ? '' : 'text-danger-text' }}" dir="ltr">{{ $external ?: __('No external drive configured') }}</span>
            <span class="text-xs num text-muted" dir="ltr">{{ $cloud ?: __('No cloud sync folder (optional)') }}</span>
        </div>
        <div class="kpi justify-between">
            <span class="kpi-label">{{ __('Actions') }}</span>
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="backupNow" class="btn btn-primary" wire:loading.attr="disabled" wire:target="backupNow">
                    <span wire:loading.remove wire:target="backupNow">{{ __('Back up now') }}</span><span wire:loading wire:target="backupNow">{{ __('Working...') }}</span>
                </button>
                @if (auth()->user()->isAdmin())<button type="button" wire:click="askRestore" class="btn btn-secondary">{{ __('Restore from a file') }}</button>@endif
                <a href="{{ route('settings.index', ['tab' => 'backup']) }}" class="btn btn-ghost">{{ __('Settings') }}</a>
            </div>
        </div>
    </div>

    @unless ($external)
        <div class="alert-warning">{{ __('A backup stored only on the same physical disk does not protect against disk failure. Configure an external drive in Settings > Backup.') }}</div>
    @endunless

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('File') }}</th><th class="text-end">{{ __('Size') }}</th><th>{{ __('Copies') }}</th><th>{{ __('Status') }}</th><th>{{ __('Message') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="num text-xs">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ __('labels.backup.'.$log->type) }}</td>
                    <td class="num text-xs" dir="ltr">{{ $log->filename }}</td>
                    <td class="text-end num text-xs">{{ $log->size ? number_format($log->size / 1048576, 2).' MB' : '' }}</td>
                    <td class="text-xs num" dir="ltr">@foreach ($log->copies ?? [] as $c)<div>{{ $c }}</div>@endforeach</td>
                    <td><span class="{{ status_badge($log->status) }}">{{ __('labels.status.'.$log->status) }}</span></td>
                    <td class="text-xs max-w-xs">{{ $log->message }}</td>
                    <td class="text-end whitespace-nowrap">
                        @if ($log->status === 'success' && $log->path)
                            <button type="button" wire:click="verify({{ $log->id }})" class="btn btn-ghost btn-sm">{{ __('Verify') }}</button>
                            <a href="{{ route('backups.download', $log) }}" class="btn btn-ghost btn-sm"><x-icon name="download" class="w-4 h-4"/></a>
                            @if (auth()->user()->isAdmin())<button type="button" wire:click="askRestore({{ $log->id }})" class="btn btn-ghost btn-sm text-danger-text">{{ __('Restore') }}</button>@endif
                        @endif
                    </td>
                </tr>
            @empty <x-empty colspan="8"/> @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}

    <x-modal show="showRestore" :title="__('Restore a backup')">
        <div class="space-y-3 text-sm">
            <div class="alert-danger">{{ __('All current data will be replaced by the backup. A safety backup of the current data is created automatically first, and the application is locked during the restore.') }}</div>
            @unless ($restoreId)
                <x-field :label="__('Backup file (.zip)')" error="restoreUpload"><input type="file" wire:model="restoreUpload" accept=".zip" class="input py-1.5"></x-field>
            @endunless
            <x-field :label="__('Archive password (if encrypted)')"><input type="password" wire:model="restorePassword" class="input" autocomplete="off"></x-field>
            <x-field :label="__('Type RESTORE to confirm')" error="confirmText"><input type="text" wire:model="confirmText" class="input num" dir="ltr"></x-field>
            <p class="text-xs text-muted">{{ __('For very large databases, use the command line instead: php artisan dermovive:restore "path\\to\\file.zip"') }}</p>
        </div>
        <x-slot:footer>
            <button type="button" class="btn btn-secondary" @click="open = false">{{ __('Cancel') }}</button>
            <button type="button" wire:click="restore" class="btn btn-danger" wire:loading.attr="disabled" wire:target="restore">
                <span wire:loading.remove wire:target="restore">{{ __('Restore') }}</span><span wire:loading wire:target="restore">{{ __('Restoring...') }}</span>
            </button>
        </x-slot:footer>
    </x-modal>
</div>
