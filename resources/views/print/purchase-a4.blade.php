@php
    $p = $purchase;
    $docTitle = __('Purchase invoice').' '.$p->number;
    $pdfUrl = route('documents.show', ['purchase', $p->id, 'pdf' => 1, 'download' => 1]);
@endphp
@include('print.partials.head')
@include('print.partials.header')
<table style="margin-top: 16px;">
    <tr>
        <td style="width: 66%; vertical-align: top;">
            <div class="box" style="border-width: 1.5px;">
                <div style="font-size: 15px;" class="bold">{{ __('Purchase invoice') }} — {{ mb_strtoupper((string) $p->supplier?->name) }}</div>
                @if ($p->supplier_invoice_number)<div class="bold">{{ __('Supplier invoice') }} : <span class="num">{{ $p->supplier_invoice_number }}</span></div>@endif
            </div>
        </td>
        <td style="width: 4%;"></td>
        <td style="width: 30%; vertical-align: top;">
            <div class="box bold" style="margin-bottom: 6px;">N° : <span class="num">{{ $p->number ?? __('DRAFT') }}</span></div>
            <div class="box bold">{{ __('Date') }} : <span class="num">{{ $p->date->format('d/m/Y') }}</span></div>
        </td>
    </tr>
</table>
<table class="grid" style="margin-top: 16px;">
    <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Designation') }}</th><th>{{ __('Batch') }}</th><th>{{ __('Expiry') }}</th><th>{{ __('Unit cost HT') }}</th><th>{{ __('Quantity') }}</th><th>{{ __('Total HT') }}</th></tr></thead>
    <tbody>
        @foreach ($p->items as $i)
            <tr><td>{{ $i->product?->sku }}</td><td>{{ $i->product?->name }}</td><td class="num">{{ $i->batch_number }}</td><td class="num">{{ $i->expiry_date?->format('m/Y') }}</td>
                <td class="center num">{{ money($i->unit_cost) }}</td><td class="center num">{{ qty($i->quantity) }}</td><td class="center num">{{ money($i->line_subtotal) }}</td></tr>
        @endforeach
        @if ((float) $p->discount_total)<tr class="tot"><td colspan="6" class="center">{{ __('Discounts') }}</td><td class="center num">{{ money($p->discount_total) }}</td></tr>@endif
        <tr class="tot"><td colspan="6" class="center">{{ __('Total price excluding taxes') }}</td><td class="center num">{{ money($p->taxable_total) }}</td></tr>
        <tr class="tot"><td colspan="6" class="center">{{ __('VAT') }}</td><td class="center num">{{ money($p->vat_total) }}</td></tr>
        <tr class="tot"><td colspan="6" class="center bold">{{ __('Total price including taxes') }}</td><td class="center num bold">{{ money($p->grand_total) }}</td></tr>
        <tr><td colspan="6" class="center">{{ __('Amount paid') }}</td><td class="center num">{{ money($p->paid_total) }}</td></tr>
        <tr><td colspan="6" class="center bold">{{ __('Remaining balance') }}</td><td class="center num bold">{{ money($p->balanceDue()) }}</td></tr>
    </tbody>
</table>
<div class="box" style="margin-top: 14px;"><span class="bold">{{ __('Amount') }} :</span> {{ \App\Support\AmountInWords::make($p->grand_total, app()->getLocale() === 'en' ? 'en' : 'fr') }}</div>
@include('print.partials.footer', ['footerNote' => $p->notes, 'signatureLabel' => __('Received by'), 'signatureName' => ''])
