@php
    $r = $receipt;
    $thermal = true;
    $isCustomer = $r->type !== 'supplier_payment';
    $docTitle = __('Receipt').' '.$r->number;
    $pdfUrl = route('documents.show', ['receipt', $r->id, 'format' => 'thermal'.($width ?? 80), 'pdf' => 1]);
@endphp
@include('print.partials.head')
<div class="center">
    @if (setting('show_logo_on_documents', '1') === '1')<img src="{{ $logoSrc }}" alt="" style="height: 42px;"><br>@endif
    <div class="bold" style="font-size: 12px;">{{ setting('company_name') }}</div>
    <div>{{ __('Tel') }} {{ setting('company_phone') }}</div>
</div>
<div style="border-top: 1px dashed #000; margin: 5px 0;"></div>
<div class="center bold">{{ __('labels.receipt_type.'.$r->type) }}</div>
<table>
    <tr><td>N°</td><td class="right bold num">{{ $r->number }}</td></tr>
    <tr><td>{{ __('Date') }}</td><td class="right num">{{ $r->date->format('d/m/Y') }}</td></tr>
    <tr><td>{{ $isCustomer ? __('Customer') : __('Supplier') }}</td><td class="right">{{ $r->partyName() }}</td></tr>
    <tr><td>{{ __('Method') }}</td><td class="right">{{ $r->paymentMethod?->label }}</td></tr>
    @if ($r->reference)<tr><td>{{ __('Ref.') }}</td><td class="right num">{{ $r->reference }}</td></tr>@endif
</table>
<div style="border-top: 1px dashed #000; margin: 5px 0;"></div>
<table><tr><td class="bold" style="font-size: 13px;">{{ __('AMOUNT') }}</td><td class="right bold num" style="font-size: 13px;">{{ money($r->amount, true) }}</td></tr></table>
<div class="center" style="font-size: 9px; margin-top: 3px;">{{ \App\Support\AmountInWords::make($r->amount, app()->getLocale() === 'en' ? 'en' : 'fr') }}</div>
@if ($r->status === 'reversed')<div class="center bold">*** {{ __('REVERSED') }} ***</div>@endif
<div style="border-top: 1px dashed #000; margin: 5px 0;"></div>
@if (setting('receipt_footer'))<div class="center">{{ setting('receipt_footer') }}</div>@endif
</div>
</body>
</html>
