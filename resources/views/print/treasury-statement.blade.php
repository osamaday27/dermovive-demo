@php
    $docTitle = __('Treasury statement').' '.$account->label;
    $pdfUrl = route('documents.show', ['treasury-statement', $account->id, 'from' => $from, 'to' => $to, 'pdf' => 1, 'download' => 1]);
@endphp
@include('print.partials.head')
@include('print.partials.header')
<div class="box bold" style="margin-top: 16px; font-size: 14px;">
    {{ __('Treasury statement') }} — {{ $account->label }}
    <span style="font-weight: normal; font-size: 11px;"> · {{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} → {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}</span>
</div>
<table class="grid" style="margin-top: 14px; font-size: 10.5px;">
    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Reference') }}</th><th>{{ __('Type') }}</th><th>{{ __('Description') }}</th><th>{{ __('In') }}</th><th>{{ __('Out') }}</th><th>{{ __('Balance') }}</th></tr></thead>
    <tbody>
        <tr class="tot"><td colspan="6" class="bold">{{ __('Opening balance') }}</td><td class="right num bold">{{ money($statement['opening']) }}</td></tr>
        @foreach ($statement['rows'] as $row)
            <tr><td class="num">{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}</td><td class="num">{{ $row['reference'] }}</td><td>{{ __('labels.treasury.'.$row['type']) }}</td>
                <td>{{ $row['description'] }}</td><td class="right num">{{ (float) $row['in'] ? money($row['in']) : '' }}</td>
                <td class="right num">{{ (float) $row['out'] ? money($row['out']) : '' }}</td><td class="right num">{{ money($row['balance']) }}</td></tr>
        @endforeach
        <tr class="tot"><td colspan="4" class="bold">{{ __('Totals') }}</td><td class="right num bold">{{ money($statement['total_in']) }}</td><td class="right num bold">{{ money($statement['total_out']) }}</td><td class="right num bold">{{ money($statement['closing']) }}</td></tr>
    </tbody>
</table>
@include('print.partials.footer', ['withSignature' => false])
