<div class="space-y-4">
    <div class="flex items-center gap-2">
        <a href="{{ route('settings.index') }}" class="btn btn-ghost btn-sm">← {{ __('Settings') }}</a>
        <input type="search" wire:model.live.debounce.300ms="search" class="input w-72" placeholder="{{ __('Action, document, reason') }}">
    </div>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('User') }}</th><th>{{ __('Action') }}</th><th>{{ __('Entity') }}</th><th>{{ __('Reason') }}</th><th>{{ __('IP') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="num text-xs">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td><td>{{ $log->user?->name ?? __('System') }}</td>
                    <td class="num text-xs">{{ $log->action }}</td><td class="num text-xs">{{ $log->auditable_type }} {{ $log->auditable_id ? '#'.$log->auditable_id : '' }}</td>
                    <td class="text-xs">{{ $log->reason }}</td><td class="num text-xs">{{ $log->ip }}</td>
                    <td class="text-end"><button type="button" wire:click="$set('openId', {{ $openId === $log->id ? 'null' : $log->id }})" class="btn btn-ghost btn-sm">{{ __('Details') }}</button></td>
                </tr>
                @if ($openId === $log->id)
                    <tr><td colspan="7" class="bg-page">
                        <div class="grid grid-cols-2 gap-3 text-xs num" dir="ltr">
                            <pre class="whitespace-pre-wrap">{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            <pre class="whitespace-pre-wrap">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        </div>
                    </td></tr>
                @endif
            @empty <x-empty colspan="7"/> @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
