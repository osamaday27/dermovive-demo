<div class="kpi max-w-xs"><span class="kpi-label">{{ __('Total payables (net)') }}</span><span class="kpi-value">{{ money($data['total']) }}</span></div>
<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Supplier') }}</th><th>{{ __('Phone') }}</th><th class="text-end">{{ __('Balance (we owe)') }}</th><th>{{ __('Last transaction') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($data['rows'] as $r)
            <tr><td class="num">{{ $r->code }}</td><td>{{ $r->name }}</td><td class="num">{{ $r->phone }}</td><td class="text-end num font-medium">{{ money($r->balance) }}</td>
                <td class="num">{{ \Carbon\Carbon::parse($r->last_date)->format('d/m/Y') }}</td>
                <td class="text-end"><a href="{{ route('statements', ['type' => 'suppliers', 'party' => $r->id]) }}" class="btn btn-ghost btn-sm">{{ __('Statement') }}</a></td></tr>
        @empty <x-empty colspan="6"/> @endforelse
        </tbody>
    </table>
</div>
{{ $data['rows']->links() }}
