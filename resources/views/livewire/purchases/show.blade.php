<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-2">
        <h2 class="text-lg font-semibold num">{{ $p->number }}</h2>
        <span class="{{ status_badge($p->payment_status) }}">{{ __('labels.status.'.$p->payment_status) }}</span>
        @if ($p->return_status !== 'none')<span class="badge-neutral">{{ __('labels.status.returned_'.$p->return_status) }}</span>@endif
        <div class="ms-auto flex gap-2">
            <a href="{{ route('documents.show', ['purchase', $p->id, 'print' => 1]) }}" target="_blank" class="btn btn-secondary"><x-icon name="printer" class="w-4 h-4"/>{{ __('Print') }}</a>
            <a href="{{ route('documents.show', ['purchase', $p->id, 'pdf' => 1, 'download' => 1]) }}" class="btn btn-secondary">PDF</a>
            @can('receipts.create')@if ((float) $p->balanceDue() > 0)<a href="{{ route('receipts.create', ['type' => 'supplier_payment', 'party' => $p->supplier_id]) }}" class="btn btn-primary">{{ __('Pay supplier') }}</a>@endif @endcan
            @can('returns.purchases')@if ($p->return_status !== 'full')<a href="{{ route('returns.purchases.create', ['purchase' => $p->id]) }}" class="btn btn-secondary">{{ __('Return to supplier') }}</a>@endif @endcan
        </div>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="card lg:col-span-2 overflow-x-auto">
            <table class="table">
                <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Batch') }}</th><th>{{ __('Expiry') }}</th><th class="text-end">{{ __('Qty') }}</th><th class="text-end">{{ __('Unit cost HT') }}</th><th class="text-end">{{ __('VAT') }}</th><th class="text-end">{{ __('Total HT') }}</th><th class="text-end">{{ __('Returned') }}</th></tr></thead>
                <tbody>
                @foreach ($p->items as $i)
                    <tr><td>{{ $i->product?->sku }} — {{ $i->product?->name }}</td><td class="num">{{ $i->batch_number }}</td><td class="num">{{ $i->expiry_date?->format('d/m/Y') ?? '—' }}</td>
                        <td class="text-end num">{{ qty($i->quantity) }}</td><td class="text-end num">{{ money($i->unit_cost) }}</td><td class="text-end num">{{ rtrim(rtrim($i->vat_rate, '0'), '.') }}%</td>
                        <td class="text-end num">{{ money($i->line_subtotal) }}</td><td class="text-end num">{{ (float) $i->returned_qty ? qty($i->returned_qty) : '—' }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card">
            <dl class="card-body text-sm space-y-2">
                <div class="flex justify-between"><dt class="text-muted">{{ __('Supplier') }}</dt><dd><a href="{{ route('suppliers.show', $p->supplier_id) }}" class="text-primary">{{ $p->supplier?->name }}</a></dd></div>
                <div class="flex justify-between"><dt class="text-muted">{{ __('Supplier invoice') }}</dt><dd class="num">{{ $p->supplier_invoice_number ?: '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">{{ __('Date') }}</dt><dd class="num">{{ $p->date->format('d/m/Y') }}</dd></div>
                <div class="flex justify-between border-t border-line pt-2"><dt class="text-muted">{{ __('Total HT') }}</dt><dd class="num">{{ money($p->taxable_total) }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">{{ __('VAT') }}</dt><dd class="num">{{ money($p->vat_total) }}</dd></div>
                <div class="flex justify-between font-semibold"><dt>{{ __('Total TTC') }}</dt><dd class="num">{{ money($p->grand_total, true) }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">{{ __('Paid') }}</dt><dd class="num">{{ money($p->paid_total) }}</dd></div>
                <div class="flex justify-between font-semibold"><dt>{{ __('Remaining') }}</dt><dd class="num">{{ money($p->balanceDue()) }}</dd></div>
                @foreach ($p->allocations as $a)
                    <div class="flex justify-between text-xs text-muted"><span class="num">{{ $a->receipt?->number }} · {{ $a->receipt?->paymentMethod?->label }}</span><span class="num">{{ money($a->amount) }}</span></div>
                @endforeach
            </dl>
        </div>
    </div>
</div>
