<div class="kpi max-w-xs"><span class="kpi-label">{{ __('Outstanding supplier payments') }}</span><span class="kpi-value">{{ money($data['outstanding']) }}</span></div>
<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>{{ __('Label') }}</th><th class="text-end">{{ __('Count / Qty') }}</th><th class="text-end">{{ __('Total HT') }}</th><th class="text-end">{{ __('Total TTC') }}</th></tr></thead>
        <tbody>
        @forelse ($data['rows'] as $r)
            <tr><td>{{ $r->label }}</td><td class="text-end num">{{ $r->n !== null ? qty($r->n) : '' }}</td><td class="text-end num">{{ $r->ht !== null ? money($r->ht) : '' }}</td><td class="text-end num">{{ money($r->ttc) }}</td></tr>
        @empty <x-empty colspan="4"/> @endforelse
        </tbody>
    </table>
</div>
