@php
    $r = $return;
    $isSales = $kind === 'sales';
    $party = $isSales ? $r->customer : $r->supplier;
    $origin = $isSales ? $r->invoice?->number : $r->purchaseInvoice?->number;
    $title = $isSales ? __('Credit note (sales return)') : __('Purchase return note');
    $docTitle = $title.' '.$r->number;
    $pdfUrl = route('documents.show', [$isSales ? 'sales-return' : 'purchase-return', $r->id, 'pdf' => 1, 'download' => 1]);
@endphp
@include('print.partials.head')
@include('print.partials.header')
<table style="margin-top: 16px;">
    <tr>
        <td style="width: 66%; vertical-align: top;">
            <div class="box" style="border-width: 1.5px;">
                <div style="font-size: 15px;" class="bold">{{ $title }} — {{ mb_strtoupper((string) $party?->name) }}</div>
                <div class="bold">{{ __('Original document') }} : <span class="num">{{ $origin }}</span></div>
                @if ($r->reason)<div>{{ __('Reason') }} : {{ $r->reason->label }}</div>@endif
            </div>
        </td>
        <td style="width: 4%;"></td>
        <td style="width: 30%; vertical-align: top;">
            <div class="box bold" style="margin-bottom: 6px;">N° : <span class="num">{{ $r->number }}</span></div>
            <div class="box bold">{{ __('Date') }} : <span class="num">{{ $r->date->format('d/m/Y') }}</span></div>
        </td>
    </tr>
</table>
<table class="grid" style="margin-top: 16px;">
    <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Designation') }}</th><th>{{ __('Quantity') }}</th>@if ($isSales)<th>{{ __('Condition') }}</th>@endif<th>{{ __('Total HT') }}</th></tr></thead>
    <tbody>
        @foreach ($r->items as $i)
            <tr><td>{{ $i->product?->sku }}</td><td>{{ $i->product?->name }}</td><td class="center num">{{ qty($i->quantity) }}</td>
                @if ($isSales)<td class="center">{{ $i->condition === 'damaged' ? __('Damaged / expired') : __('Resaleable') }}</td>@endif
                <td class="center num">{{ money($i->line_subtotal) }}</td></tr>
        @endforeach
        @php $span = $isSales ? 4 : 3; @endphp
        <tr class="tot"><td colspan="{{ $span }}" class="center">{{ __('Total price excluding taxes') }}</td><td class="center num">{{ money($r->subtotal) }}</td></tr>
        <tr class="tot"><td colspan="{{ $span }}" class="center">{{ __('VAT') }}</td><td class="center num">{{ money($r->vat_total) }}</td></tr>
        <tr class="tot"><td colspan="{{ $span }}" class="center bold">{{ __('Total price including taxes') }}</td><td class="center num bold">{{ money($r->total) }}</td></tr>
        <tr><td colspan="{{ $span }}" class="center">{{ __('Refunded') }}</td><td class="center num">{{ money($r->refund_amount) }}</td></tr>
        <tr><td colspan="{{ $span }}" class="center">{{ $isSales ? __('Credited to customer account') : __('Deducted from amount owed') }}</td><td class="center num">{{ money((float) $r->total - (float) $r->refund_amount) }}</td></tr>
    </tbody>
</table>
<div class="box" style="margin-top: 14px;"><span class="bold">{{ __('Amount') }} :</span> {{ \App\Support\AmountInWords::make($r->total, app()->getLocale() === 'en' ? 'en' : 'fr') }}</div>
@include('print.partials.footer', ['footerNote' => $r->notes])
