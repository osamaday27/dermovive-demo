<div class="flex flex-wrap items-center gap-1 border-b border-line">
    @can('purchases.view')
        <a href="{{ route('purchases.index') }}" class="tab {{ $active === 'purchases' ? 'active' : '' }}">{{ __('Purchase invoices') }}</a>
    @endcan
    @can('returns.purchases')
        <a href="{{ route('returns.purchases') }}" class="tab {{ $active === 'returns' ? 'active' : '' }}">{{ __('Purchase Returns') }}</a>
    @endcan
</div>
