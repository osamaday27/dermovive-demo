<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Simple multilingual lookup tables managed from Settings. */
    private array $lookups = [
        'customer_categories', 'supplier_categories', 'product_categories', 'brands', 'units',
        'return_reasons', 'adjustment_reasons', 'expense_categories',
    ];

    public function up(): void
    {
        foreach ($this->lookups as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name_ar');
                $table->string('name_en');
                $table->string('name_fr');
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        Schema::create('expense_subcategories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_category_id')->constrained('expense_categories');
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('name_fr');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('treasury_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('name_fr');
            $table->string('type', 20)->default('cash'); // cash | bank | mobile
            $table->string('account_number')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('name_fr');
            $table->foreignId('treasury_account_id')->nullable()->constrained('treasury_accounts')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('treasury_accounts');
        Schema::dropIfExists('expense_subcategories');
        foreach (array_reverse($this->lookups) as $name) {
            Schema::dropIfExists($name);
        }
    }
};
