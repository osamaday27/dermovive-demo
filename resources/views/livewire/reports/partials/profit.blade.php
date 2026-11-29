@php $p = $data['profit']; $s = $data['summary']; @endphp
<div class="card max-w-2xl">
    <table class="table">
        <tbody>
        <tr><td>{{ __('Sales HT (posted invoices)') }}</td><td class="text-end num">{{ money($s['gross_ht']) }}</td></tr>
        <tr><td>− {{ __('Sales returns HT') }}</td><td class="text-end num">{{ money($s['returns_ht']) }}</td></tr>
        <tr class="font-semibold"><td>= {{ __('Revenue (net sales HT)') }}</td><td class="text-end num">{{ money($p['revenue']) }}</td></tr>
        <tr><td>− {{ __('Cost of goods sold (batch cost, net of returns)') }}</td><td class="text-end num">{{ money($p['cogs']) }}</td></tr>
        <tr class="font-semibold"><td>= {{ __('Gross profit') }}</td><td class="text-end num">{{ money($p['gross_profit']) }}</td></tr>
        <tr><td>− {{ __('Operating expenses HT (posted)') }}</td><td class="text-end num">{{ money($p['expenses']) }}</td></tr>
        <tr><td>− {{ __('Inventory losses (write-offs and negative adjustments)') }}</td><td class="text-end num">{{ money($p['inventory_loss']) }}</td></tr>
        <tr class="font-semibold text-base"><td>= {{ __('Net profit estimate') }}</td><td class="text-end num {{ (float) $p['net_profit'] < 0 ? 'text-danger-text' : 'text-success-text' }}">{{ money($p['net_profit']) }}</td></tr>
        <tr class="text-muted"><td>{{ __('For information: collections received in the period') }}</td><td class="text-end num">{{ money($p['collections']) }}</td></tr>
        </tbody>
    </table>
</div>
<p class="text-xs text-muted max-w-2xl">{{ __('Profit is computed on an accrual basis (invoiced sales minus cost of the batches sold). Cash collections are shown separately and never counted as profit. This is a management estimate, not a statutory financial statement.') }}</p>
