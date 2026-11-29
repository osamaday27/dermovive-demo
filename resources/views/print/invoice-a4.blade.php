@php
    $inv = $invoice;
    $docTitle = setting('invoice_title', __('Final invoice')).' '.$inv->number;
    $pdfUrl = isset($publicMode) && $publicMode ? route('public.invoice.pdf', $inv->public_token) : route('documents.show', ['invoice', $inv->id, 'pdf' => 1, 'download' => 1]);
    $hasDiscount = $inv->items->contains(fn ($i) => (float) $i->discount_amount > 0);
    $rates = $inv->items->pluck('vat_rate')->map(fn ($r) => rtrim(rtrim((string) $r, '0'), '.'))->unique()->values();
    $vatLabel = __('VAT').' '.($rates->count() === 1 ? $rates->first().'%' : '');
    $methods = $inv->allocations->filter(fn ($a) => $a->receipt && $a->receipt->status === 'posted')->map(fn ($a) => $a->receipt->paymentMethod?->label)->filter()->unique()->implode(', ');
    $cols = $hasDiscount ? 6 : 5;
@endphp
@include('print.partials.head')
@include('print.partials.header')

<table style="margin-top: 16px;">
    <tr>
        <td style="width: 66%; vertical-align: top;">
            <div class="box" style="border-width: 1.5px;">
                <div style="font-size: 15px;" class="bold">{{ setting('invoice_title', __('Final invoice')) }} {{ __('for') }} : {{ mb_strtoupper((string) $inv->customer?->name) }}</div>
                @if ($inv->order_reference)<div class="bold" style="font-size: 12.5px;">{{ __('Order No') }} : <span class="num">{{ $inv->order_reference }}</span></div>@endif
                <div style="font-size: 10.5px; margin-top: 2px;" class="muted">
                    {{ trim(($inv->customer?->address ?? '').' '.($inv->customer?->city ?? '')) }}
                    @if ($inv->customer?->phone) · {{ __('Tel') }} {{ $inv->customer->phone }}@endif
                    @if ($inv->customer?->tax_number) · NINEA {{ $inv->customer->tax_number }}@endif
                </div>
            </div>
        </td>
        <td style="width: 4%;"></td>
        <td style="width: 30%; vertical-align: top;">
            <div class="box bold" style="font-size: 12.5px; margin-bottom: 6px;">N° : <span class="num">{{ $inv->number ?? __('DRAFT') }}</span></div>
            <div class="box bold" style="font-size: 12.5px;">{{ __('Date') }} : <span class="num">{{ $inv->date->format('d/m/Y') }}</span></div>
        </td>
    </tr>
</table>

@if ($inv->status === 'cancelled')
    <div style="margin-top: 8px;"><span class="watermark">{{ __('CANCELLED') }} — {{ $inv->cancel_reason }}</span></div>
@elseif ($inv->status === 'draft')
    <div style="margin-top: 8px;"><span class="watermark">{{ __('DRAFT - NOT VALID AS INVOICE') }}</span></div>
@endif

<table class="grid" style="margin-top: 16px;">
    <thead>
        <tr>
            <th style="width: 18%;">{{ __('Product') }}</th>
            <th>{{ __('Designation') }}</th>
            <th style="width: 12%;">{{ __('Price HT') }}</th>
            <th style="width: 10%;">{{ __('Quantity') }}</th>
            @if ($hasDiscount)<th style="width: 11%;">{{ __('Discount') }}</th>@endif
            <th style="width: 16%;">{{ __('Total HT') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($inv->items as $item)
            <tr>
                <td>{{ $item->product?->sku }}</td>
                <td>{{ $item->description }}</td>
                <td class="center num">{{ money($item->unit_price) }}</td>
                <td class="center num">{{ qty($item->quantity) }}</td>
                @if ($hasDiscount)<td class="center num">{{ (float) $item->discount_amount ? money($item->discount_amount) : '' }}</td>@endif
                <td class="center num">{{ money((float) $item->line_subtotal + (float) $item->invoice_discount_share) }}</td>
            </tr>
        @endforeach
        @if ((float) $inv->invoice_discount > 0)
            <tr class="tot"><td colspan="{{ $cols - 1 }}" class="center">{{ __('Invoice discount') }}</td><td class="center num">- {{ money($inv->invoice_discount) }}</td></tr>
        @endif
        <tr class="tot"><td colspan="{{ $cols - 1 }}" class="center">{{ __('Total price excluding taxes') }}</td><td class="center num">{{ money($inv->taxable_total) }}</td></tr>
        <tr class="tot"><td colspan="{{ $cols - 1 }}" class="center">{{ $vatLabel }}</td><td class="center num">{{ money($inv->vat_total) }}</td></tr>
        <tr class="tot"><td colspan="{{ $cols - 1 }}" class="center bold">{{ __('Total price including taxes') }}</td><td class="center num bold">{{ money($inv->grand_total) }}</td></tr>
        @if ((float) $inv->paid_total > 0 || $inv->status === 'posted')
            <tr><td colspan="{{ $cols - 1 }}" class="center">{{ __('Amount paid') }}@if ($methods) ({{ $methods }})@endif</td><td class="center num">{{ money($inv->paid_total) }}</td></tr>
            @if ((float) $inv->returned_total > 0)<tr><td colspan="{{ $cols - 1 }}" class="center">{{ __('Returned (credit notes)') }}</td><td class="center num">{{ money($inv->returned_total) }}</td></tr>@endif
            <tr><td colspan="{{ $cols - 1 }}" class="center bold">{{ __('Remaining balance') }}</td><td class="center num bold">{{ money($inv->balanceDue()) }}</td></tr>
        @endif
    </tbody>
</table>

<div class="box" style="margin-top: 16px; min-height: 52px;">
    <span class="bold">{{ __('Amount') }} :</span> {{ \App\Support\AmountInWords::make($inv->grand_total, app()->getLocale() === 'en' ? 'en' : 'fr') }}
</div>

@include('print.partials.footer', ['footerNote' => setting('invoice_footer') ?: $inv->notes])
