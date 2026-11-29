<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\PublicInvoiceController;
use App\Livewire;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/login', Livewire\Auth\Login::class)->middleware('guest')->name('login');
Route::post('/logout', [AppController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/locale/{locale}', [AppController::class, 'locale'])->name('locale');

// Public invoice links (only meaningful when the app is reachable from the internet).
Route::get('/i/{token}', [PublicInvoiceController::class, 'show'])->middleware('throttle:30,1')->name('public.invoice');
Route::get('/i/{token}/pdf', [PublicInvoiceController::class, 'pdf'])->middleware('throttle:30,1')->name('public.invoice.pdf');

Route::middleware('auth')->group(function () {
    Route::get('/', Livewire\Dashboard::class)->name('dashboard');

    Route::get('/customers', Livewire\Customers\Index::class)->middleware('can:customers.view')->name('customers.index');
    Route::get('/customers/{customer}', Livewire\Customers\Show::class)->middleware('can:customers.view')->name('customers.show');
    Route::get('/suppliers', Livewire\Suppliers\Index::class)->middleware('can:suppliers.view')->name('suppliers.index');
    Route::get('/suppliers/{supplier}', Livewire\Suppliers\Show::class)->middleware('can:suppliers.view')->name('suppliers.show');
    Route::get('/products', Livewire\Products\Index::class)->middleware('can:products.view')->name('products.index');

    Route::get('/inventory', Livewire\Inventory\Index::class)->middleware('can:inventory.view')->name('inventory.index');
    Route::get('/inventory/stock', Livewire\Inventory\Stock::class)->middleware('can:inventory.view')->name('inventory.stock');
    Route::get('/inventory/movements', Livewire\Inventory\Movements::class)->middleware('can:inventory.view')->name('inventory.movements');
    Route::get('/inventory/adjust/{kind?}', Livewire\Inventory\Adjust::class)->middleware('can:inventory.adjust')->name('inventory.adjust');
    Route::get('/inventory/adjustments', Livewire\Inventory\Adjustments::class)->middleware('can:inventory.view')->name('inventory.adjustments');

    Route::get('/pos', Livewire\Sales\Pos::class)->middleware('can:sales.create')->name('pos');
    Route::get('/pos/{invoice}', Livewire\Sales\Pos::class)->middleware('can:sales.create')->name('pos.edit');
    Route::get('/invoices', Livewire\Sales\Invoices::class)->name('invoices.index');
    Route::get('/invoices/{invoice}', Livewire\Sales\InvoiceShow::class)->name('invoices.show');

    Route::get('/receipts', Livewire\Receipts\Index::class)->middleware('can:receipts.view')->name('receipts.index');
    Route::get('/receipts/create/{type?}', Livewire\Receipts\Create::class)->middleware('can:receipts.create')->name('receipts.create');

    Route::get('/purchases', Livewire\Purchases\Index::class)->middleware('can:purchases.view')->name('purchases.index');
    Route::get('/purchases/create', Livewire\Purchases\Form::class)->middleware('can:purchases.manage')->name('purchases.create');
    Route::get('/purchases/{purchase}/edit', Livewire\Purchases\Form::class)->middleware('can:purchases.manage')->name('purchases.edit');
    Route::get('/purchases/{purchase}', Livewire\Purchases\Show::class)->middleware('can:purchases.view')->name('purchases.show');

    Route::get('/returns/sales', Livewire\Returns\SalesReturns::class)->middleware('can:returns.sales')->name('returns.sales');
    Route::get('/returns/sales/create', Livewire\Returns\SalesReturnForm::class)->middleware('can:returns.sales')->name('returns.sales.create');
    Route::get('/returns/purchases', Livewire\Returns\PurchaseReturns::class)->middleware('can:returns.purchases')->name('returns.purchases');
    Route::get('/returns/purchases/create', Livewire\Returns\PurchaseReturnForm::class)->middleware('can:returns.purchases')->name('returns.purchases.create');

    Route::get('/statements/{type}', Livewire\Statements\Statement::class)->whereIn('type', ['customers', 'suppliers'])->name('statements');

    Route::get('/expenses', Livewire\Expenses\Index::class)->middleware('can:expenses.view')->name('expenses.index');
    Route::get('/treasury', Livewire\Treasury\Index::class)->middleware('can:treasury.view')->name('treasury.index');
    Route::get('/reports', Livewire\Reports\Index::class)->name('reports.index');

    Route::get('/users', Livewire\Users\Index::class)->middleware('can:users.manage')->name('users.index');
    Route::get('/roles', Livewire\Users\Roles::class)->middleware('can:users.manage')->name('roles.index');
    Route::get('/settings', Livewire\Settings\Index::class)->middleware('can:settings.manage')->name('settings.index');
    Route::get('/settings/lists/{list?}', Livewire\Settings\Lookups::class)->middleware('can:settings.manage')->name('settings.lookups');
    Route::get('/audit', Livewire\Settings\AuditLog::class)->middleware('can:settings.manage')->name('audit.index');
    Route::get('/backups', Livewire\Backups\Index::class)->middleware('can:backups.manage')->name('backups.index');
    Route::get('/backups/{log}/download', [AppController::class, 'downloadBackup'])->name('backups.download');
    Route::get('/attachments/{attachment}', [AppController::class, 'attachment'])->name('attachments.download');

    Route::get('/documents/{type}/{id}', [DocumentController::class, 'show'])->whereNumber('id')->name('documents.show');
    Route::get('/export/{what}', [ExportController::class, 'export'])->name('export');
});

// رابط مؤقت لإعادة بناء الجداول وتشغيل البيانات التجريبية على Wasmer (يُحذف بعد الاستخدام)
Route::get('/run-test-seeder-secret', function () {
    try {
        Artisan::call('optimize:clear');

        Artisan::call('migrate:fresh', [
            '--seed' => true,
            '--force' => true,
        ]);
        $output = "1. Migrate & Base Seed:\n" . Artisan::output();

        if (class_exists(\Database\Seeders\DemoDataSeeder::class)) {
            Artisan::call('db:seed', [
                '--class' => 'DemoDataSeeder',
                '--force' => true,
            ]);
            $output .= "\n2. DemoDataSeeder:\n" . Artisan::output();
        }

        if (class_exists(\Database\Seeders\TestDataSeeder::class)) {
            Artisan::call('db:seed', [
                '--class' => 'TestDataSeeder',
                '--force' => true,
            ]);
            $output .= "\n3. TestDataSeeder:\n" . Artisan::output();
        }

        return 'تم التنفيذ بنجاح:<br><pre>' . $output . '</pre>';
    } catch (\Throwable $e) {
        return 'حدث خطأ:<br><pre>' . $e->getMessage() . '</pre>';
    }
});
