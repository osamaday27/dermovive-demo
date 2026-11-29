<a href="{{ route('inventory.index') }}" class="inline-flex items-center gap-1.5 text-sm text-muted hover:text-primary"><x-icon name="arrow-back" class="w-4 h-4 rtl:rotate-180"/>{{ __('Back to inventory') }}</a>
<div class="flex flex-wrap items-center gap-1 border-b border-line">
    <a href="{{ route('inventory.stock') }}" class="tab {{ $active === 'stock' ? 'active' : '' }}">{{ __('Current stock') }}</a>
    <a href="{{ route('inventory.movements') }}" class="tab {{ $active === 'movements' ? 'active' : '' }}">{{ __('Stock movements') }}</a>
    <a href="{{ route('inventory.adjustments') }}" class="tab {{ $active === 'adjustments' ? 'active' : '' }}">{{ __('Adjustments') }}</a>
    @can('inventory.adjust')
        <div class="ms-auto flex gap-2 pb-2">
            <a href="{{ route('inventory.adjust', ['kind' => 'opening']) }}" class="btn btn-secondary btn-sm"><x-icon name="plus" class="w-4 h-4"/>{{ __('Opening stock / stock in') }}</a>
            <a href="{{ route('inventory.adjust', ['kind' => 'adjustment']) }}" class="btn btn-primary btn-sm">{{ __('Stock adjustment') }}</a>
        </div>
    @endcan
</div>
