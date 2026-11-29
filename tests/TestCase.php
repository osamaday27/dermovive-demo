<?php

namespace Tests;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\TreasuryAccount;
use App\Models\User;
use App\Services\StockAdjustmentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flush();
        $this->seed(DatabaseSeeder::class);
        Setting::flush();
        $this->admin = User::query()->where('username', 'admin')->firstOrFail();
        $this->actingAs($this->admin);
    }

    protected function product(array $attrs = []): Product
    {
        static $n = 0;
        $n++;

        return Product::query()->create($attrs + [
            'sku' => 'P'.$n, 'name' => 'Product '.$n, 'selling_price' => 4950, 'purchase_price' => 3000, 'is_active' => true,
        ]);
    }

    protected function customer(array $attrs = []): Customer
    {
        static $n = 0;
        $n++;

        return Customer::query()->create($attrs + ['code' => 'CT'.$n, 'name' => 'Customer '.$n, 'is_active' => true]);
    }

    protected function supplier(): Supplier
    {
        return Supplier::query()->create(['code' => 'ST'.uniqid(), 'name' => 'Supplier', 'is_active' => true]);
    }

    protected function cash(): TreasuryAccount
    {
        return TreasuryAccount::query()->where('code', 'CASH')->firstOrFail();
    }

    /** Put stock into a product as an opening batch. */
    protected function stock(Product $product, string $batch, int $qty, int $cost, ?string $expiry = null): void
    {
        app(StockAdjustmentService::class)->opening(today()->toDateString(), 'test', [[
            'product_id' => $product->id, 'batch_number' => $batch, 'quantity' => $qty, 'unit_cost' => $cost,
            'expiry_date' => $expiry ?? today()->addYear()->toDateString(),
        ]]);
    }
}
