@php
    $inv = $invoice;
    $thermal = true;
    $docTitle = __('Ticket').' '.$inv->number;
    $pdfUrl = route('documents.show', ['invoice', $inv->id, 'format' => 'thermal'.($width ?? 80), 'pdf' => 1]);
    $methods = $inv->allocations->filter(fn ($a) => $a->receipt && $a->receipt->status === 'posted')->map(fn ($a) => $a->receipt->paymentMethod?->label)->filter()->unique()->implode(', ');
@endphp
@include('print.partials.head')
<div class="center">
    @if (setting('show_logo_on_documents', '1') === '1')<img src="{{ $logoSrc }}" alt="" style="height: 42px;"><br>@endif
    <div class="bold" style="font-size: 12px;">{{ setting('company_name') }}</div>
    <div>{{ setting('company_address') }}</div>
    <div>{{ __('Tel') }} {{ setting('company_phone') }}</div>
    @if (setting('tax_number'))<div>NINEA {{ setting('tax_number') }}</div>@endif
</div>
<div style="border-top: 1px dashed #000; margin: 5px 0;"></div>
<table>
    <tr><td>{{ __('Invoice') }}</td><td class="right bold num">{{ $inv->number ?? __('DRAFT') }}</td></tr>
    <tr><td>{{ __('Date') }}</td><td class="right num">{{ $inv->date->format('d/m/Y') }} {{ $inv->posted_at?->format('H:i') }}</td></tr>
    <tr><td>{{ __('Customer') }}</td><td class="right">{{ $inv->customer?->name }}</td></tr>
    @if ($inv->salesperson)<tr><td>{{ __('Seller') }}</td><td class="right">{{ $inv->salesperson->name }}</td></tr>@endif
</table>
@if ($inv->status === 'cancelled')<div class="center bold" style="margin-top: 4px;">*** {{ __('CANCELLED') }} ***</div>@endif
<div style="border-top: 1px dashed #000; margin: 5px 0;"></div>
<table>
    @foreach ($inv->items as $item)
        <tr><td colspan="2" class="left">{{ $item->description }}</td></tr>
        <tr>
            <td class="left num muted">{{ qty($item->quantity) }} x {{ money($item->unit_price) }}@if ((float) $item->discount_amount) - {{ money($item->discount_amount) }}@endif</td>
            <td class="right num">{{ money((float) $item->line_subtotal + (float) $item->invoice_discount_share) }}</td>
        </tr>
    @endforeach
</table>
<div style="border-top: 1px dashed #000; margin: 5px 0;"></div>
<table>
    @if ((float) $inv->invoice_discount)<tr><td>{{ __('Discount') }}</td><td class="right num">-{{ money($inv->invoice_discount) }}</td></tr>@endif
    <tr><td>{{ __('Total HT') }}</td><td class="right num">{{ money($inv->taxable_total) }}</td></tr>
    <tr><td>{{ __('VAT') }}</td><td class="right num">{{ money($inv->vat_total) }}</td></tr>
    <tr><td class="bold" style="font-size: 12px;">{{ __('TOTAL TTC') }}</td><td class="right bold num" style="font-size: 12px;">{{ money($inv->grand_total, true) }}</td></tr>
    <tr><td>{{ __('Paid') }}@if ($methods) ({{ $methods }})@endif</td><td class="right num">{{ money($inv->paid_total) }}</td></tr>
    <tr><td class="bold">{{ __('Remaining') }}</td><td class="right bold num">{{ money($inv->balanceDue()) }}</td></tr>
</table>
<div style="border-top: 1px dashed #000; margin: 5px 0;"></div>
<div class="center" style="font-size: 9px;">{{ \App\Support\AmountInWords::make($inv->grand_total, app()->getLocale() === 'en' ? 'en' : 'fr') }}</div>
@if (setting('receipt_footer'))<div class="center" style="margin-top: 4px;">{{ setting('receipt_footer') }}</div>@endif
</div>
</body>
</html>
