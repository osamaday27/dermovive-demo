<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->nullable()->unique(); // assigned at posting
            $table->date('date');
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('salesperson_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('order_reference', 60)->nullable(); // "Commande N"
            $table->string('status', 20)->default('draft'); // draft | posted | cancelled
            $table->string('payment_status', 20)->default('unpaid'); // unpaid | partial | paid
            $table->string('return_status', 20)->default('none'); // none | partial | full
            $table->decimal('subtotal', 15, 2)->default(0);         // sum(qty * price)
            $table->decimal('line_discount_total', 15, 2)->default(0);
            $table->decimal('invoice_discount', 15, 2)->default(0);
            $table->decimal('taxable_total', 15, 2)->default(0);    // HT after discounts
            $table->decimal('vat_total', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);      // TTC
            $table->decimal('paid_total', 15, 2)->default(0);       // maintained by ReceiptService inside transactions
            $table->decimal('returned_total', 15, 2)->default(0);   // maintained by SalesReturnService
            $table->text('notes')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->string('public_token', 64)->nullable()->unique();
            $table->timestamp('public_token_expires_at')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['customer_id', 'date']);
            $table->index(['status', 'date']);
            $table->index(['salesperson_id', 'date']);
            $table->index('payment_status');
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->string('description')->nullable();
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('discount_amount', 15, 2)->default(0);       // line discount
            $table->decimal('invoice_discount_share', 15, 2)->default(0); // share of invoice-level discount
            $table->decimal('vat_rate', 5, 2)->default(0);                // frozen at posting
            $table->decimal('line_subtotal', 15, 2)->default(0);          // HT after all discounts
            $table->decimal('vat_amount', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);             // TTC
            $table->decimal('unit_cost', 15, 4)->default(0);              // weighted cost of allocated batches
            $table->decimal('returned_qty', 15, 3)->default(0);
            $table->timestamps();
            $table->index('product_id');
        });

        // FEFO allocation of each invoice line to concrete batches.
        Schema::create('invoice_item_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_item_id')->constrained('invoice_items')->cascadeOnDelete();
            $table->foreignId('product_batch_id')->constrained('product_batches');
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_cost', 15, 4);
            $table->decimal('returned_qty', 15, 3)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_item_batches');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
