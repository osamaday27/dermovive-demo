<div>
    <header class="mb-8 pb-5 border-b border-line">
        <h2 class="text-2xl font-bold text-ink">{{ __('Reports') }}</h2>
        <p class="text-sm text-muted mt-1.5">{{ __('Choose a report to view, filter, print or export.') }}</p>
    </header>

    <div class="space-y-12">
        @foreach ($groups as $group => $reports)
            <section>
                <div class="flex items-center gap-3 mb-5 border-s-4 border-primary ps-3">
                    <h3 class="text-lg font-bold text-ink">{{ __($group) }}</h3>
                    <span class="badge-neutral num">{{ count($reports) }}</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($reports as $key => [$icon, $description])
                        <x-module-card :icon="$icon" :href="route('reports.index', ['report' => $key])"
                            :title="__($available[$key][1])"
                            :description="__($description)"
                            :action="__('View report')"/>
                    @endforeach
                </div>
            </section>
        @endforeach

        <section>
            <div class="flex items-center gap-3 mb-5 border-s-4 border-line ps-3">
                <h3 class="text-lg font-bold text-ink">{{ __('Related pages') }}</h3>
            </div>
            <div class="flex flex-wrap gap-3">
                @can('inventory.view')<a href="{{ route('inventory.movements') }}" class="btn btn-secondary">{{ __('Stock movements') }}</a>@endcan
                @can('statements.customers')<a href="{{ route('statements', 'customers') }}" class="btn btn-secondary">{{ __('Customer Statements') }}</a>@endcan
                @can('statements.suppliers')<a href="{{ route('statements', 'suppliers') }}" class="btn btn-secondary">{{ __('Supplier Statements') }}</a>@endcan
                @can('treasury.view')<a href="{{ route('treasury.index') }}" class="btn btn-secondary">{{ __('Treasury statements') }}</a>@endcan
            </div>
        </section>
    </div>
</div>
