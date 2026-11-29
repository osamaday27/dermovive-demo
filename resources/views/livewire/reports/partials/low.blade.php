<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Product') }}</th><th class="text-end">{{ __('Stock') }}</th><th class="text-end">{{ __('Minimum') }}</th><th class="text-end">{{ __('Reorder level') }}</th></tr></thead>
        <tbody>
        @forelse ($data['rows'] as $r)
            <tr><td class="num">{{ $r->sku }}</td><td>{{ $r->name }}</td><td class="text-end num {{ (float) $r->qty <= 0 ? 'text-danger-text' : 'text-warning-text' }}">{{ qty($r->qty) }}</td><td class="text-end num">{{ qty($r->min_stock) }}</td><td class="text-end num">{{ qty($r->reorder_level) }}</td></tr>
        @empty <x-empty colspan="5"/> @endforelse
        </tbody>
    </table>
</div>
{{ $data['rows']->links() }}
