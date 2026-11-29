@php
    $r = $receipt;
    $isCustomer = $r->type !== 'supplier_payment';
    $party = $isCustomer ? $r->customer : $r->supplier;
    $title = match ($r->type) {
        'supplier_payment' => __('Supplier payment voucher'),
        'sale_payment' => __('Payment receipt'),
        default => __('Collection receipt'),
    };
    $docTitle = $title.' '.$r->number;
    $pdfUrl = route('documents.show', ['receipt', $r->id, 'pdf' => 1, 'download' => 1]);
@endphp
@include('print.partials.head')
@include('print.partials.header')

<table style="margin-top: 16px;">
    <tr>
        <td style="width: 66%; vertical-align: top;">
            <div class="box" style="border-width: 1.5px;">
                <div style="font-size: 15px;" class="bold">{{ $title }}</div>
                <div class="bold" style="font-size: 12.5px;">{{ $isCustomer ? __('Received from') : __('Paid to') }} : {{ mb_strtoupper((string) $party?->name) }}</div>
                @if ($party?->phone)<div class="muted" style="font-size: 10.5px;">{{ __('Tel') }} {{ $party->phone }}</div>@endif
            </div>
        </td>
        <td style="width: 4%;"></td>
        <td style="width: 30%; vertical-align: top;">
            <div class="box bold" style="font-size: 12.5px; margin-bottom: 6px;">N° : <span class="num">{{ $r->number }}</span></div>
            <div class="box bold" style="font-size: 12.5px;">{{ __('Date') }} : <span class="num">{{ $r->date->format('d/m/Y') }}</span></div>
        </td>
    </tr>
</table>

@if ($r->status === 'reversed')
    <div style="margin-top: 8px;"><span class="watermark">{{ __('REVERSED') }} — {{ $r->reverse_reason }}</span></div>
@endif

<table class="grid" style="margin-top: 16px;">
    <tbody>
        <tr><td style="width: 35%;" class="bold">{{ __('Amount') }}</td><td class="num bold" style="font-size: 15px;">{{ money($r->amount, true) }}</td></tr>
        <tr><td class="bold">{{ __('Amount in words') }}</td><td>{{ \App\Support\AmountInWords::make($r->amount, app()->getLocale() === 'en' ? 'en' : 'fr') }}</td></tr>
        <tr><td class="bold">{{ __('Payment method') }}</td><td>{{ $r->paymentMethod?->label }}</td></tr>
        <tr><td class="bold">{{ __('Account') }}</td><td>{{ $r->account?->label }}</td></tr>
        @if ($r->reference)<tr><td class="bold">{{ __('Reference') }}</td><td class="num">{{ $r->reference }}</td></tr>@endif
        @if ($r->description)<tr><td class="bold">{{ __('Description') }}</td><td>{{ $r->description }}</td></tr>@endif
    </tbody>
</table>

@if ($r->allocations->isNotEmpty())
    <table class="grid" style="margin-top: 12px;">
        <thead><tr><th>{{ __('Settled document') }}</th><th style="width: 30%;">{{ __('Amount allocated') }}</th></tr></thead>
        <tbody>
            @foreach ($r->allocations as $a)
                <tr><td class="num">{{ $docs[$a->allocatable_id] ?? '#'.$a->allocatable_id }}</td><td class="center num">{{ money($a->amount) }}</td></tr>
            @endforeach
            @php $unallocated = (float) $r->amount - (float) $r->allocations->sum('amount'); @endphp
            @if ($unallocated > 0.009)<tr><td>{{ __('Advance on account') }}</td><td class="center num">{{ money($unallocated) }}</td></tr>@endif
        </tbody>
    </table>
@else
    <p style="margin-top: 10px;">{{ __('Recorded as an advance on account.') }}</p>
@endif

<p style="margin-top: 10px;" class="muted">{{ $isCustomer ? __('Customer balance after this receipt') : __('Amount still owed to the supplier') }} : <span class="num bold">{{ money($balance, true) }}</span></p>

@include('print.partials.footer', ['footerNote' => setting('receipt_footer'), 'signatureLabel' => __('Cashier'), 'signatureName' => $r->creator?->name])
