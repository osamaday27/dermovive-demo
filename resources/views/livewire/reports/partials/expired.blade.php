<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Product') }}</th><th>{{ __('Batch') }}</th><th>{{ __('Expiry') }}</th><th class="text-end">{{ __('Days') }}</th><th class="text-end">{{ __('Quantity') }}</th></tr></thead>
        <tbody>
        @forelse ($data['rows'] as $r)
            @php $d = \Carbon\Carbon::parse($r->expiry_date); @endphp
            <tr><td class="num">{{ $r->sku }}</td><td>{{ $r->name }}</td><td class="num">{{ $r->batch_number }}</td><td class="num">{{ $d->format('d/m/Y') }}</td>
                <td class="text-end num {{ $d->isPast() ? 'text-danger-text' : 'text-warning-text' }}">{{ (int) today()->diffInDays($d, false) }}</td><td class="text-end num">{{ qty($r->qty_on_hand) }}</td></tr>
        @empty <x-empty colspan="6"/> @endforelse
        </tbody>
    </table>
</div>
{{ $data['rows']->links() }}
<p class="text-xs text-muted">{{ __('Expired batches are never sold. Write them off with a stock adjustment (reason: Expired).') }}</p>
