@php
    $inv = $invoice;
    $docTitle = __('Delivery note').' '.$inv->number;
    $pdfUrl = route('documents.show', ['invoice', $inv->id, 'format' => 'delivery', 'pdf' => 1, 'download' => 1]);
    $c = $inv->customer;
@endphp
@include('print.partials.head')

<table>
    <tr>
        <td style="width: 68%; vertical-align: top;" class="left">
            <div class="center" style="font-size: 22px; font-weight: bold; text-decoration: underline; color: #333;">{{ __('Delivery note') }}</div>
            <div class="bold" style="font-size: 13px; margin-top: 6px; color: #333;">{{ __('Delivery slip') }} N° <span class="num">{{ $inv->number }}</span> — {{ $inv->date->format('d/m/Y') }}</div>
            <div class="bold" style="font-size: 13px; margin-top: 4px; color: #333;">{{ __('Delivered to') }} : {{ $c?->name }}</div>
            @if ($c?->address || $c?->city)<div class="bold" style="font-size: 12px; color: #333;">{{ mb_strtoupper(trim($c->address.' '.$c->city)) }}</div>@endif
            @if ($c?->phone)<div style="font-size: 12px; color: #333;">{{ __('Tel') }} : <span class="num">{{ $c->phone }}</span></div>@endif
            @if ($inv->order_reference)<div style="font-size: 12px; color: #333;">{{ __('Order No') }} : <span class="num">{{ $inv->order_reference }}</span></div>@endif
        </td>
        <td style="width: 32%; vertical-align: top; text-align: right;">
            <img src="{{ $logoSrc }}" alt="" style="height: 95px;">
        </td>
    </tr>
</table>

<table style="margin-top: 10px;"><tr><td class="band-rose" style="height: 8px; width: 35%;"></td><td class="band-teal" style="height: 8px;"></td></tr></table>

<table style="margin-top: 16px;">
    <tr>
        <td style="font-size: 20px;" class="left">{{ mb_strtoupper((string) setting('company_name')) }}</td>
        <td style="font-size: 13px; color: #1D4ED8; text-decoration: underline;" class="right">{{ __('Tel') }} : {{ setting('company_phone') }}</td>
    </tr>
</table>

<table class="grid" style="margin-top: 24px;">
    <thead><tr><th class="left bold" style="width: 30%; background: #fff; font-size: 13px;">C.I.P</th><th class="left bold" style="background: #fff; font-size: 13px;">{{ mb_strtoupper(__('Designation')) }}</th><th class="left bold" style="width: 15%; background: #fff; font-size: 13px;">{{ __('QTY') }}</th></tr></thead>
    <tbody>
        @foreach ($inv->items as $item)
            <tr>
                <td class="center" style="font-size: 13px; padding: 10px 6px;">{{ $item->product?->sku }}</td>
                <td style="font-size: 13px; padding: 10px 6px;">{{ $item->description }}</td>
                <td class="num" style="font-size: 13px; padding: 10px 6px;">{{ qty($item->quantity) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table style="margin-top: 26px;"><tr><td class="band-rose" style="height: 8px; width: 35%;"></td><td class="band-teal" style="height: 8px;"></td></tr></table>

<table style="margin-top: 28px;">
    <tr>
        <td style="width: 50%;" class="left bold">{{ __('The receiver') }}<div class="muted" style="font-weight: normal; margin-top: 50px; font-size: 10px;">{{ __('Name, date and signature') }}</div></td>
        <td style="width: 50%;" class="right bold">{{ setting('company_name') }}<div class="muted" style="font-weight: normal; margin-top: 50px; font-size: 10px;">{{ __('Delivered by') }}</div></td>
    </tr>
</table>
</div>
</body>
</html>
