<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('treasury_account_id')->constrained('treasury_accounts');
            $table->date('date');
            $table->string('type', 40);
            $table->decimal('amount_in', 15, 2)->default(0);
            $table->decimal('amount_out', 15, 2)->default(0);
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->string('line_ref', 40)->default('main');
            $table->string('reference', 60)->nullable();
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['source_type', 'source_id', 'line_ref'], 'treasury_tx_source_unique');
            $table->index(['treasury_account_id', 'date']);
            $table->index(['type', 'date']);
        });

        Schema::create('treasury_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->date('date');
            $table->foreignId('from_account_id')->constrained('treasury_accounts');
            $table->foreignId('to_account_id')->constrained('treasury_accounts');
            $table->decimal('amount', 15, 2);
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('posted');
            $table->text('reverse_reason')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Manual cash in / cash out / opening balance on a treasury account.
        Schema::create('treasury_entries', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->date('date');
            $table->foreignId('treasury_account_id')->constrained('treasury_accounts');
            $table->string('kind', 20); // opening | cash_in | cash_out
            $table->decimal('amount', 15, 2);
            $table->text('description');
            $table->string('status', 20)->default('posted');
            $table->text('reverse_reason')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->string('type', 30); // sale_payment | collection | supplier_payment
            $table->date('date');
            $table->foreignId('customer_id')->nullable()->constrained('customers');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers');
            $table->decimal('amount', 15, 2);
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->foreignId('treasury_account_id')->constrained('treasury_accounts');
            $table->string('reference', 100)->nullable();
            $table->string('description')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('posted'); // posted | reversed
            $table->timestamp('reversed_at')->nullable();
            $table->text('reverse_reason')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['customer_id', 'date']);
            $table->index(['supplier_id', 'date']);
            $table->index(['type', 'date']);
        });

        Schema::create('receipt_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained('receipts')->cascadeOnDelete();
            $table->string('allocatable_type', 30); // invoice | purchase_invoice
            $table->unsignedBigInteger('allocatable_id');
            $table->decimal('amount', 15, 2);
            $table->timestamps();
            $table->index(['allocatable_type', 'allocatable_id']);
        });

        Schema::create('sales_returns', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->date('date');
            $table->foreignId('invoice_id')->constrained('invoices');
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('return_reason_id')->nullable()->constrained('return_reasons')->nullOnDelete();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('vat_total', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('cost_total', 15, 2)->default(0);
            $table->decimal('refund_amount', 15, 2)->default(0);
            $table->foreignId('refund_account_id')->nullable()->constrained('treasury_accounts');
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('posted');
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['customer_id', 'date']);
        });

        Schema::create('sales_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_return_id')->constrained('sales_returns')->cascadeOnDelete();
            $table->foreignId('invoice_item_id')->constrained('invoice_items');
            $table->foreignId('product_id')->constrained('products');
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('vat_rate', 5, 2)->default(0);
            $table->decimal('line_subtotal', 15, 2);
            $table->decimal('vat_amount', 15, 2);
            $table->decimal('line_total', 15, 2);
            $table->decimal('unit_cost', 15, 4)->default(0);
            $table->string('condition', 20)->default('resaleable'); // resaleable | damaged
            $table->timestamps();
        });

        Schema::create('purchase_returns', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->date('date');
            $table->foreignId('purchase_invoice_id')->constrained('purchase_invoices');
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->foreignId('return_reason_id')->nullable()->constrained('return_reasons')->nullOnDelete();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('vat_total', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('refund_amount', 15, 2)->default(0);
            $table->foreignId('refund_account_id')->nullable()->constrained('treasury_accounts');
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('posted');
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_return_id')->constrained('purchase_returns')->cascadeOnDelete();
            $table->foreignId('purchase_invoice_item_id')->constrained('purchase_invoice_items');
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('product_batch_id')->constrained('product_batches');
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_cost', 15, 2);
            $table->decimal('vat_rate', 5, 2)->default(0);
            $table->decimal('line_subtotal', 15, 2);
            $table->decimal('vat_amount', 15, 2);
            $table->decimal('line_total', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_return_items');
        Schema::dropIfExists('purchase_returns');
        Schema::dropIfExists('sales_return_items');
        Schema::dropIfExists('sales_returns');
        Schema::dropIfExists('receipt_allocations');
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('treasury_entries');
        Schema::dropIfExists('treasury_transfers');
        Schema::dropIfExists('treasury_transactions');
    }
};
