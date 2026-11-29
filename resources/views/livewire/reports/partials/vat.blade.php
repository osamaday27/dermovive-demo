@php $v = $data['vat']; @endphp
<div class="card max-w-2xl">
    <table class="table">
        <tbody>
        <tr><td>{{ __('VAT collected on sales') }}</td><td class="text-end num">{{ money($v['sales_vat']) }}</td></tr>
        <tr><td>− {{ __('VAT on sales returns') }}</td><td class="text-end num">{{ money($v['sales_return_vat']) }}</td></tr>
        <tr class="font-semibold"><td>= {{ __('Output VAT') }}</td><td class="text-end num">{{ money($v['output_vat']) }}</td></tr>
        <tr><td>{{ __('VAT on purchases') }}</td><td class="text-end num">{{ money($v['purchase_vat']) }}</td></tr>
        <tr><td>− {{ __('VAT on purchase returns') }}</td><td class="text-end num">{{ money($v['purchase_return_vat']) }}</td></tr>
        <tr><td>+ {{ __('VAT on expenses') }}</td><td class="text-end num">{{ money($v['expense_vat']) }}</td></tr>
        <tr class="font-semibold"><td>= {{ __('Input VAT') }}</td><td class="text-end num">{{ money($v['input_vat']) }}</td></tr>
        <tr class="font-semibold text-base"><td>{{ __('Net VAT (output − input)') }}</td><td class="text-end num">{{ money($v['net_vat']) }}</td></tr>
        </tbody>
    </table>
</div>
<p class="text-xs text-muted max-w-2xl">{{ __('Each posted document keeps the VAT rate in force when it was posted. Confirm deductibility rules with your accountant.') }}</p>
