<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Product') }}</th><th>{{ __('Batch') }}</th><th class="text-end">{{ __('Difference') }}</th><th class="text-end">{{ __('Value') }}</th></tr></thead>
        <tbody>
        @forelse ($data['rows'] as $r)
            <tr><td class="num">{{ $r->number }}</td><td class="num">{{ \Carbon\Carbon::parse($r->date)->format('d/m/Y') }}</td><td>{{ $r->kind === 'opening' ? __('Opening stock / stock in') : $r->reason }}</td>
                <td>{{ $r->sku }} — {{ $r->name }}</td><td class="num">{{ $r->batch_number }}</td>
                <td class="text-end num {{ (float) $r->diff_qty < 0 ? 'text-danger-text' : 'text-success-text' }}">{{ qty($r->diff_qty) }}</td><td class="text-end num">{{ money($r->value) }}</td></tr>
        @empty <x-empty colspan="7"/> @endforelse
        </tbody>
    </table>
</div>
{{ $data['rows']->links() }}
