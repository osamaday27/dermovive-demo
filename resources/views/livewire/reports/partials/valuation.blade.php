<div class="kpi max-w-xs"><span class="kpi-label">{{ __('Inventory value (cost)') }}</span><span class="kpi-value">{{ money($data['total']) }}</span></div>
<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Product') }}</th><th>{{ __('Category') }}</th><th class="text-end">{{ __('Quantity') }}</th><th class="text-end">{{ __('Average cost') }}</th><th class="text-end">{{ __('Value') }}</th><th>{{ __('Nearest expiry') }}</th></tr></thead>
        <tbody>
        @forelse ($data['rows'] as $r)
            <tr><td class="num">{{ $r->sku }}</td><td>{{ $r->name }}</td><td>{{ $r->cat }}</td><td class="text-end num">{{ qty($r->qty) }}</td>
                <td class="text-end num">{{ money((float) $r->qty ? (float) $r->value / (float) $r->qty : 0) }}</td><td class="text-end num">{{ money($r->value) }}</td>
                <td class="num">{{ $r->next_expiry ? \Carbon\Carbon::parse($r->next_expiry)->format('d/m/Y') : '—' }}</td></tr>
        @empty <x-empty colspan="7"/> @endforelse
        </tbody>
    </table>
</div>
{{ $data['rows']->links() }}
<p class="text-xs text-muted">{{ __('Costing method: actual batch cost (each batch keeps its purchase cost; sales use the FEFO batches).') }}</p>
