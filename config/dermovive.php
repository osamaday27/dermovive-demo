<?php

return [
    // Public base URL for shareable invoice links (domain or secure tunnel). Empty = local only.
    'public_share_url' => env('PUBLIC_SHARE_URL', ''),

    'locales' => [
        'ar' => ['name' => 'العربية', 'dir' => 'rtl'],
        'fr' => ['name' => 'Français', 'dir' => 'ltr'],
        'en' => ['name' => 'English', 'dir' => 'ltr'],
    ],

    // Every permission the application checks. Roles store a subset of these keys.
    'permissions' => [
        'dashboard.view',
        'customers.view', 'customers.manage',
        'suppliers.view', 'suppliers.manage',
        'products.view', 'products.manage',
        'inventory.view', 'inventory.adjust',
        'sales.create', 'sales.view_all', 'sales.cancel', 'discount.override', 'credit.override',
        'receipts.view', 'receipts.create', 'receipts.reverse',
        'purchases.view', 'purchases.manage',
        'returns.sales', 'returns.purchases',
        'statements.customers', 'statements.suppliers', 'ledger.adjust',
        'expenses.view', 'expenses.manage', 'expenses.reverse',
        'treasury.view', 'treasury.manage',
        'reports.sales', 'reports.inventory', 'reports.financial',
        'settings.manage', 'users.manage', 'backups.manage',
    ],
];
