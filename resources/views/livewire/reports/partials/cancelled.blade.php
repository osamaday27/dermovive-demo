<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Customer') }}</th><th class="text-end">{{ __('Total TTC') }}</th><th>{{ __('Cancelled on') }}</th><th>{{ __('Reason') }}</th></tr></thead>
        <tbody>
        @forelse ($data['rows'] as $r)
            <tr><td><a href="{{ route('invoices.show', $r->id) }}" class="text-primary num">{{ $r->number }}</a></td><td class="num">{{ \Carbon\Carbon::parse($r->date)->format('d/m/Y') }}</td><td>{{ $r->name }}</td>
                <td class="text-end num">{{ money($r->grand_total) }}</td><td class="num">{{ $r->cancelled_at ? \Carbon\Carbon::parse($r->cancelled_at)->format('d/m/Y H:i') : '' }}</td><td class="text-xs">{{ $r->cancel_reason }}</td></tr>
        @empty <x-empty colspan="6"/> @endforelse
        </tbody>
    </table>
</div>
{{ $data['rows']->links() }}
