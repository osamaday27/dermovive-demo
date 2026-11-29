<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\StockAdjustmentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * OPTIONAL development / training data: php artisan db:seed --class=DemoDataSeeder
 * Never run it on the production database.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        Auth::loginUsingId(DB::table('users')->where('username', 'admin')->value('id'));
        $skin = DB::table('product_categories')->where('name_en', 'Skincare')->value('id');
        $brand = DB::table('brands')->value('id');
        $unit = DB::table('units')->where('name_en', 'Tube')->value('id');

        $products = [
            ['DERMO CIC', 'Crème Cicatrisante 50 gm', 4950, 3000],
            ['DERMOWHIT CR.NUIT', 'Crème Clarifiante Hydratante 50gm', 5500, 3300],
            ['DERMO SUN50', 'Écran solaire SPF50 50ml', 7200, 4100],
            ['DERMO HYD', 'Crème Hydratante Visage 50ml', 4500, 2600],
        ];
        $opening = [];
        foreach ($products as $i => [$sku, $name, $price, $cost]) {
            $p = Product::query()->firstOrCreate(['sku' => $sku], [
                'name' => $name, 'name_fr' => $name, 'product_category_id' => $skin, 'brand_id' => $brand, 'unit_id' => $unit,
                'selling_price' => $price, 'wholesale_price' => round($price * 0.92), 'retail_price' => $price, 'purchase_price' => $cost,
                'min_stock' => 20, 'reorder_level' => 30, 'is_active' => true,
            ]);
            $opening[] = ['product_id' => $p->id, 'batch_number' => 'LOT-'.(2600 + $i), 'quantity' => 200, 'unit_cost' => $cost,
                'expiry_date' => now()->addMonths(10 + $i * 4)->toDateString()];
        }
        if (! DB::table('stock_movements')->exists()) {
            app(StockAdjustmentService::class)->opening(today()->toDateString(), 'Demo opening stock', $opening);
        }

        Customer::query()->firstOrCreate(['code' => 'C0001'], ['name' => 'DUO PHARM', 'city' => 'Dakar',
            'customer_category_id' => DB::table('customer_categories')->value('id'), 'is_active' => true]);
        Customer::query()->firstOrCreate(['code' => 'C0002'], ['name' => 'Laborex Sénégal', 'city' => 'Dakar',
            'address' => 'Boîte postale 2066 - Dakar', 'phone' => '(221) 869.02.02', 'price_tier' => 'wholesale',
            'customer_category_id' => DB::table('customer_categories')->where('name_en', 'Distributor')->value('id'), 'is_active' => true]);
        Supplier::query()->firstOrCreate(['code' => 'S0001'], ['name' => 'Dermovive Egypt Factory', 'is_active' => true]);
    }
}
