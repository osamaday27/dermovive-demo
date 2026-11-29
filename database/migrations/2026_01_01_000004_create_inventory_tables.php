<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 60)->unique();      // C.I.P / product code
            $table->string('barcode', 60)->nullable()->unique();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('name_en')->nullable();
            $table->string('name_fr')->nullable();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->foreignId('product_category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->decimal('purchase_price', 15, 2)->default(0);
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->decimal('wholesale_price', 15, 2)->default(0);
            $table->decimal('retail_price', 15, 2)->default(0);
            $table->decimal('min_stock', 15, 3)->default(0);
            $table->decimal('max_stock', 15, 3)->default(0);
            $table->decimal('reorder_level', 15, 3)->default(0);
            $table->decimal('vat_rate', 5, 2)->nullable(); // null = use default VAT
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('name');
            $table->index(['is_active', 'product_category_id']);
        });

        Schema::create('product_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products');
            $table->string('batch_number', 60);
            $table->string('warehouse', 30)->default('MAIN'); // reserved for multi-warehouse expansion
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->unsignedBigInteger('purchase_invoice_id')->nullable();
            $table->date('manufacture_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->decimal('unit_cost', 15, 4)->default(0);
            $table->decimal('qty_received', 15, 3)->default(0);
            // Projection of SUM(stock_movements.quantity) for this batch; updated only inside posting transactions.
            $table->decimal('qty_on_hand', 15, 3)->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'batch_number', 'warehouse']);
            $table->index(['product_id', 'expiry_date']);
            $table->index('expiry_date');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('product_batch_id')->constrained('product_batches');
            $table->date('date');
            $table->string('type', 40);
            $table->decimal('quantity', 15, 3); // signed: + in, - out
            $table->decimal('unit_cost', 15, 4)->default(0);
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->string('line_ref', 60);
            $table->string('reference', 60)->nullable();
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['source_type', 'source_id', 'line_ref'], 'stock_mv_source_unique');
            $table->index(['product_id', 'date']);
            $table->index(['type', 'date']);
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->nullable()->unique();
            $table->string('kind', 20)->default('adjustment'); // adjustment | opening
            $table->date('date');
            $table->foreignId('adjustment_reason_id')->nullable()->constrained('adjustment_reasons')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('posted');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_adjustment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_adjustment_id')->constrained('stock_adjustments')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('product_batch_id')->nullable()->constrained('product_batches');
            $table->string('batch_number', 60)->nullable();
            $table->date('expiry_date')->nullable();
            $table->decimal('current_qty', 15, 3)->default(0);
            $table->decimal('new_qty', 15, 3)->default(0);
            $table->decimal('diff_qty', 15, 3)->default(0);
            $table->decimal('unit_cost', 15, 4)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustment_items');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('product_batches');
        Schema::dropIfExists('products');
    }
};
