<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Customer') }}</th><th class="text-end">{{ __('Total TTC') }}</th><th class="text-end">{{ __('Returned') }}</th><th class="text-end">{{ __('Paid') }}</th><th class="text-end">{{ __('Due') }}</th><th class="text-end">{{ __('Age (days)') }}</th></tr></thead>
        <tbody>
        @forelse ($data['rows'] as $r)
            <tr><td><a href="{{ route('invoices.show', $r->id) }}" class="text-primary num">{{ $r->number }}</a></td><td class="num">{{ \Carbon\Carbon::parse($r->date)->format('d/m/Y') }}</td><td>{{ $r->name }}</td>
                <td class="text-end num">{{ money($r->grand_total) }}</td><td class="text-end num">{{ money($r->returned_total) }}</td><td class="text-end num">{{ money($r->paid_total) }}</td>
                <td class="text-end num font-medium">{{ money($r->due) }}</td><td class="text-end num">{{ \Carbon\Carbon::parse($r->date)->diffInDays(today()) }}</td></tr>
        @empty <x-empty colspan="8"/> @endforelse
        </tbody>
    </table>
</div>
{{ $data['rows']->links() }}
