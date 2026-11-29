<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Party') }}</th><th>{{ __('Original document') }}</th><th class="text-end">{{ __('Total HT') }}</th><th class="text-end">{{ __('VAT') }}</th><th class="text-end">{{ __('Total TTC') }}</th><th class="text-end">{{ __('Refund') }}</th></tr></thead>
        <tbody>
        @forelse ($data['rows'] as $r)
            <tr><td class="num">{{ $r->number }}</td><td class="num">{{ \Carbon\Carbon::parse($r->date)->format('d/m/Y') }}</td><td>{{ $r->name }}</td><td class="num">{{ $r->doc }}</td>
                <td class="text-end num">{{ money($r->subtotal) }}</td><td class="text-end num">{{ money($r->vat_total) }}</td><td class="text-end num">{{ money($r->total) }}</td><td class="text-end num">{{ money($r->refund_amount) }}</td></tr>
        @empty <x-empty colspan="8"/> @endforelse
        </tbody>
    </table>
</div>
{{ $data['rows']->links() }}
