<div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
    <div class="card xl:col-span-2 overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Category') }}</th><th>{{ __('Subcategory') }}</th><th class="text-end">{{ __('Count') }}</th><th class="text-end">{{ __('Amount HT') }}</th><th class="text-end">{{ __('VAT') }}</th><th class="text-end">{{ __('Total') }}</th></tr></thead>
            <tbody>
            @forelse ($data['byCategory'] as $r)
                <tr><td>{{ $r->cat }}</td><td>{{ $r->sub ?? '—' }}</td><td class="text-end num">{{ $r->n }}</td><td class="text-end num">{{ money($r->ht) }}</td><td class="text-end num">{{ money($r->vat) }}</td><td class="text-end num">{{ money($r->total) }}</td></tr>
            @empty <x-empty colspan="6"/> @endforelse
            </tbody>
            <tfoot><tr><td colspan="5">{{ __('Total') }}</td><td class="text-end num">{{ money($data['byCategory']->sum('total')) }}</td></tr></tfoot>
        </table>
    </div>
    <div class="space-y-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('By payment method') }}</h3></div>
            <table class="table"><tbody>
            @foreach ($data['byMethod'] as $r)<tr><td>{{ $r->label }}</td><td class="text-end num">{{ money($r->total) }}</td></tr>@endforeach
            </tbody></table>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('Monthly summary') }}</h3></div>
            <table class="table"><tbody>
            @foreach ($data['monthly'] as $m => $v)<tr><td class="num">{{ $m }}</td><td class="text-end num">{{ money($v) }}</td></tr>@endforeach
            </tbody></table>
        </div>
    </div>
</div>
