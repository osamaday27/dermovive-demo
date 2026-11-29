@php $s = $data['summary']; @endphp
<div class="grid grid-cols-2 md:grid-cols-5 gap-3">
    <div class="kpi"><span class="kpi-label">{{ __('Invoices') }}</span><span class="kpi-value">{{ $s['count'] }}</span></div>
    <div class="kpi"><span class="kpi-label">{{ __('Sales HT') }}</span><span class="kpi-value">{{ money($s['gross_ht']) }}</span></div>
    <div class="kpi"><span class="kpi-label">{{ __('Returns HT') }}</span><span class="kpi-value">{{ money($s['returns_ht']) }}</span></div>
    <div class="kpi"><span class="kpi-label">{{ __('Net sales HT') }}</span><span class="kpi-value">{{ money($s['net_ht']) }}</span></div>
    <div class="kpi"><span class="kpi-label">{{ __('Net sales TTC') }}</span><span class="kpi-value">{{ money($s['net_ttc']) }}</span></div>
</div>
<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>{{ __('Label') }}</th><th class="text-end">{{ in_array($dimension, ['product', 'category']) ? __('Quantity') : __('Count') }}</th><th class="text-end">{{ __('Total HT') }}</th><th class="text-end">{{ __('Total TTC') }}</th></tr></thead>
        <tbody>
        @forelse ($data['rows'] as $r)
            <tr><td>{{ $dimension === 'day' ? \Carbon\Carbon::parse($r['label'])->format('d/m/Y') : $r['label'] }}</td><td class="text-end num">{{ qty($r['n']) }}</td>
                <td class="text-end num">{{ money($r['ht']) }}</td><td class="text-end num">{{ money($r['ttc']) }}</td></tr>
        @empty <x-empty colspan="4"/> @endforelse
        </tbody>
        <tfoot><tr><td>{{ __('Total') }}</td><td></td><td class="text-end num">{{ money(collect($data['rows'])->sum(fn ($r) => (float) $r['ht'])) }}</td><td class="text-end num">{{ money(collect($data['rows'])->sum(fn ($r) => (float) $r['ttc'])) }}</td></tr></tfoot>
    </table>
</div>
<p class="text-xs text-muted">{{ __('Sales are taken from posted invoices. "By payment method" shows money actually received (collections), not revenue.') }}</p>
