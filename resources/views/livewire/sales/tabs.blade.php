@php $u = auth()->user(); @endphp
<div class="flex flex-wrap items-center gap-1 border-b border-line">
    @if ($u->hasPermission('sales.create') || $u->hasPermission('sales.view_all'))
        <a href="{{ route('invoices.index') }}" class="tab {{ $active === 'invoices' ? 'active' : '' }}">{{ __('Sales Invoices') }}</a>
    @endif
    @can('returns.sales')
        <a href="{{ route('returns.sales') }}" class="tab {{ $active === 'returns' ? 'active' : '' }}">{{ __('Sales Returns') }}</a>
    @endcan
</div>
