<div class="kpi max-w-xs"><span class="kpi-label">{{ __('Total receivables (net)') }}</span><span class="kpi-value">{{ money($data['total']) }}</span></div>
<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Phone') }}</th><th class="text-end">{{ __('Credit limit') }}</th><th class="text-end">{{ __('Balance') }}</th><th>{{ __('Last transaction') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($data['rows'] as $r)
            <tr><td class="num">{{ $r->code }}</td><td>{{ $r->name }}</td><td class="num">{{ $r->phone }}</td><td class="text-end num">{{ (float) $r->credit_limit ? money($r->credit_limit) : '—' }}</td>
                <td class="text-end num font-medium {{ (float) $r->balance < 0 ? 'text-success-text' : ((float) $r->credit_limit > 0 && (float) $r->balance > (float) $r->credit_limit ? 'text-danger-text' : '') }}">{{ money($r->balance) }}</td>
                <td class="num">{{ \Carbon\Carbon::parse($r->last_date)->format('d/m/Y') }}</td>
                <td class="text-end"><a href="{{ route('statements', ['type' => 'customers', 'party' => $r->id]) }}" class="btn btn-ghost btn-sm">{{ __('Statement') }}</a></td></tr>
        @empty <x-empty colspan="7"/> @endforelse
        </tbody>
    </table>
</div>
{{ $data['rows']->links() }}
<p class="text-xs text-muted">{{ __('Negative balances are customer advances (credit on account).') }}</p>
