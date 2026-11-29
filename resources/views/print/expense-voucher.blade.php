@php
    $e = $expense;
    $docTitle = __('Expense voucher').' '.$e->number;
    $pdfUrl = route('documents.show', ['expense', $e->id, 'pdf' => 1, 'download' => 1]);
@endphp
@include('print.partials.head')
@include('print.partials.header')
<table style="margin-top: 16px;">
    <tr>
        <td style="width: 66%;"><div class="box bold" style="font-size: 15px; border-width: 1.5px;">{{ __('Expense voucher') }}</div></td>
        <td style="width: 4%;"></td>
        <td style="width: 30%;">
            <div class="box bold" style="margin-bottom: 6px;">N° : <span class="num">{{ $e->number ?? __('DRAFT') }}</span></div>
            <div class="box bold">{{ __('Date') }} : <span class="num">{{ $e->date->format('d/m/Y') }}</span></div>
        </td>
    </tr>
</table>
@if ($e->status === 'reversed')<div style="margin-top: 8px;"><span class="watermark">{{ __('REVERSED') }} — {{ $e->reverse_reason }}</span></div>@endif
<table class="grid" style="margin-top: 16px;">
    <tbody>
        <tr><td style="width: 35%;" class="bold">{{ __('Category') }}</td><td>{{ $e->category?->label }}@if ($e->subcategory) / {{ $e->subcategory->label }}@endif</td></tr>
        <tr><td class="bold">{{ __('Description') }}</td><td>{{ $e->description }}</td></tr>
        <tr><td class="bold">{{ __('Payee') }}</td><td>{{ $e->payee ?: $e->supplier?->name }}</td></tr>
        <tr><td class="bold">{{ __('Amount HT') }}</td><td class="num">{{ money($e->amount) }}</td></tr>
        <tr><td class="bold">{{ __('VAT') }}</td><td class="num">{{ money($e->vat_amount) }}</td></tr>
        <tr class="tot"><td class="bold">{{ __('Total') }}</td><td class="num bold">{{ money($e->total, true) }}</td></tr>
        <tr><td class="bold">{{ __('Amount in words') }}</td><td>{{ \App\Support\AmountInWords::make($e->total, app()->getLocale() === 'en' ? 'en' : 'fr') }}</td></tr>
        <tr><td class="bold">{{ __('Paid from') }}</td><td>{{ $e->account?->label }} — {{ $e->paymentMethod?->label }}</td></tr>
        @if ($e->notes)<tr><td class="bold">{{ __('Notes') }}</td><td>{{ $e->notes }}</td></tr>@endif
    </tbody>
</table>
<table style="margin-top: 26px;">
    <tr>
        <td class="center bold" style="width: 33%;">{{ __('Prepared by') }}<div class="muted" style="font-weight: normal; margin-top: 40px;">{{ $e->creator?->name }}</div></td>
        <td class="center bold" style="width: 33%;">{{ __('Beneficiary') }}</td>
        <td class="center bold" style="width: 34%;">{{ __('Approved by') }}</td>
    </tr>
</table>
@include('print.partials.footer', ['withSignature' => false])
