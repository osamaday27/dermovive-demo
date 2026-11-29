<div class="space-y-5">
    <div>
        <h2 class="text-lg font-semibold text-ink">{{ __('Inventory') }}</h2>
        <p class="text-sm text-muted">{{ __('Choose an inventory operation to continue.') }}</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
        <x-module-card icon="archive" :href="route('inventory.stock')"
            :title="__('Current stock')"
            :description="__('View available quantities for each product with batch and expiry details.')"
            :action="__('View stock')"/>
        <x-module-card icon="arrows" :href="route('inventory.movements')"
            :title="__('Stock movements')"
            :description="__('Track the history of incoming, outgoing and transferred stock.')"
            :action="__('View movements')"/>
        <x-module-card icon="adjust" :href="route('inventory.adjustments')"
            :title="__('Stock adjustments')"
            :description="__('Record physical stock counts and handle shortages and surpluses.')"
            :action="__('Manage adjustments')"/>
    </div>
</div>
