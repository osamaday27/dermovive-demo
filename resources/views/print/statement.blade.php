@php
    $docTitle = __('Account statement').' '.$party->name;
    $pdfUrl = route('documents.show', [$isCustomer ? 'customer-statement' : 'supplier-statement', $party->id, 'from' => $from, 'to' => $to, 'pdf' => 1, 'download' => 1]);
@endphp
@include('print.partials.head')
@include('print.partials.header')
<table style="margin-top: 16px;">
    <tr>
        <td style="width: 66%; vertical-align: top;">
            <div class="box" style="border-width: 1.5px;">
                <div style="font-size: 15px;" class="bold">{{ __('Account statement') }} — {{ mb_strtoupper($party->name) }}</div>
                <div>{{ $isCustomer ? __('Customer') : __('Supplier') }} <span class="num">{{ $party->code }}</span>@if ($party->phone) · {{ __('Tel') }} {{ $party->phone }}@endif</div>
            </div>
        </td>
        <td style="width: 4%;"></td>
        <td style="width: 30%; vertical-align: top;">
            <div class="box bold" style="margin-bottom: 6px;">{{ __('From') }} : <span class="num">{{ \Carbon\Carbon::parse($from)->format('d/m/Y') }}</span></div>
            <div class="box bold">{{ __('To') }} : <span class="num">{{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}</span></div>
        </td>
    </tr>
</table>
<table class="grid" style="margin-top: 14px; font-size: 10.5px;">
    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Number') }}</th><th>{{ __('Type') }}</th><th>{{ __('Description') }}</th><th>{{ __('Debit') }}</th><th>{{ __('Credit') }}</th><th>{{ __('Balance') }}</th></tr></thead>
    <tbody>
        <tr class="tot"><td colspan="6" class="bold">{{ __('Opening balance') }}</td><td class="right num bold">{{ money($statement['opening']) }}</td></tr>
        @foreach ($statement['rows'] as $row)
            <tr>
                <td class="num">{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}</td><td class="num">{{ $row['reference'] }}</td>
                <td>{{ __('labels.ledger.'.$row['type']) }}</td><td>{{ $row['description'] }}</td>
                <td class="right num">{{ (float) $row['debit'] ? money($row['debit']) : '' }}</td>
                <td class="right num">{{ (float) $row['credit'] ? money($row['credit']) : '' }}</td>
                <td class="right num">{{ money($row['balance']) }}</td>
            </tr>
        @endforeach
        <tr class="tot"><td colspan="4" class="bold">{{ __('Totals') }}</td><td class="right num bold">{{ money($statement['total_debit']) }}</td><td class="right num bold">{{ money($statement['total_credit']) }}</td><td class="right num bold">{{ money($statement['closing']) }}</td></tr>
    </tbody>
</table>
<div class="box bold" style="margin-top: 12px; font-size: 13px;">
    {{ __('Closing balance') }} : <span class="num">{{ money($statement['closing'], true) }}</span>
    — {{ $isCustomer ? ((float) $statement['closing'] >= 0 ? __('due by the customer') : __('in favour of the customer')) : ((float) $statement['closing'] >= 0 ? __('owed to the supplier') : __('in our favour')) }}
</div>
@include('print.partials.footer', ['withSignature' => true])
