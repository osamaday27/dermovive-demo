@php
    $user = auth()->user();
    $sections = [
        null => [
            ['dashboard', 'Dashboard', 'home', 'dashboard.view'],
        ],
        'Sales' => [
            ['pos', 'Sales POS', 'cart', 'sales.create'],
            ['invoices.index', 'Sales Invoices', 'document', null],
            ['receipts.index', 'Receipts', 'cash', 'receipts.view'],
            ['customers.index', 'Customers', 'users', 'customers.view'],
            ['statements', 'Customer Statements', 'book', 'statements.customers', ['type' => 'customers']],
        ],
        'Purchasing' => [
            ['purchases.index', 'Purchases', 'truck', 'purchases.view'],
            ['suppliers.index', 'Suppliers', 'building', 'suppliers.view'],
            ['statements', 'Supplier Statements', 'book', 'statements.suppliers', ['type' => 'suppliers']],
        ],
        'Stock' => [
            ['products.index', 'Products', 'cube', 'products.view'],
            ['inventory.index', 'Inventory', 'archive', 'inventory.view'],
        ],
        'Finance' => [
            ['expenses.index', 'Expenses', 'receipt', 'expenses.view'],
            ['treasury.index', 'Treasury', 'bank', 'treasury.view'],
            ['reports.index', 'Reports', 'chart', null],
        ],
        'Administration' => [
            ['users.index', 'Users', 'user-group', 'users.manage'],
            ['settings.index', 'Settings', 'cog', 'settings.manage'],
            ['backups.index', 'Backup & Restore', 'shield', 'backups.manage'],
        ],
    ];
    $canReports = $user->hasPermission('reports.sales') || $user->hasPermission('reports.inventory') || $user->hasPermission('reports.financial');
    $canInvoices = $user->hasPermission('sales.create') || $user->hasPermission('sales.view_all');
    // Returns live as tabs inside their parent module; keep the parent highlighted on those pages.
    $alsoActive = ['invoices.index' => ['returns.sales', 'returns.sales.*'], 'purchases.index' => ['returns.purchases', 'returns.purchases.*']];
@endphp

@foreach ($sections as $section => $items)
    @php
        $visible = array_filter($items, function ($i) use ($user, $canReports, $canInvoices) {
            if ($i[0] === 'reports.index') return $canReports;
            if ($i[0] === 'invoices.index') return $canInvoices;
            return $i[3] === null || $user->hasPermission($i[3]);
        });
    @endphp
    @if ($visible)
        @if ($section)
            <div class="nav-section" @isset($mobile) @else x-show="!collapsed" @endisset>{{ __($section) }}</div>
        @endif
        @foreach ($visible as $item)
            @php
                $url = route($item[0], $item[4] ?? []);
                $active = request()->url() === $url || (str_contains($item[0], '.') && request()->routeIs(\Illuminate\Support\Str::beforeLast($item[0], '.').'.*') && ! isset($item[4]))
                    || (isset($alsoActive[$item[0]]) && request()->routeIs(...$alsoActive[$item[0]]));
            @endphp
            <a href="{{ $url }}" class="nav-link {{ $active ? 'active' : '' }}" title="{{ __($item[1]) }}">
                <x-icon :name="$item[2]" class="w-5 h-5 shrink-0"/>
                <span @isset($mobile) @else x-show="!collapsed" @endisset class="truncate">{{ __($item[1]) }}</span>
            </a>
        @endforeach
    @endif
@endforeach
