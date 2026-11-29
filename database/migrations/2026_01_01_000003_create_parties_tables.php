<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('name_en')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('phone2', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->foreignId('customer_category_id')->nullable()->constrained('customer_categories')->nullOnDelete();
            $table->string('price_tier', 20)->default('selling'); // selling | wholesale | retail
            $table->string('tax_number', 60)->nullable();
            $table->decimal('credit_limit', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('name');
            $table->index('phone');
            $table->index('tax_number');
            $table->index(['is_active', 'customer_category_id']);
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('name_en')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('phone2', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->foreignId('supplier_category_id')->nullable()->constrained('supplier_categories')->nullOnDelete();
            $table->string('tax_number', 60)->nullable();
            $table->string('payment_terms')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('name');
            $table->index('phone');
        });

        // Single source of truth for customer balances. Debit = customer owes us more.
        Schema::create('customer_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers');
            $table->date('date');
            $table->string('type', 40);
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->string('line_ref', 40)->default('main');
            $table->string('reference', 60)->nullable();
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['source_type', 'source_id', 'line_ref'], 'customer_tx_source_unique');
            $table->index(['customer_id', 'date']);
        });

        // Supplier ledger. Credit = we owe the supplier more.
        Schema::create('supplier_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->date('date');
            $table->string('type', 40);
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->string('line_ref', 40)->default('main');
            $table->string('reference', 60)->nullable();
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['source_type', 'source_id', 'line_ref'], 'supplier_tx_source_unique');
            $table->index(['supplier_id', 'date']);
        });

        // Manual debit/credit notes on a customer or supplier account (authorised, with reason).
        Schema::create('ledger_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->string('party_type', 20); // customer | supplier
            $table->unsignedBigInteger('party_id');
            $table->date('date');
            $table->string('direction', 10); // debit | credit
            $table->decimal('amount', 15, 2);
            $table->text('reason');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['party_type', 'party_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_adjustments');
        Schema::dropIfExists('supplier_transactions');
        Schema::dropIfExists('customer_transactions');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('customers');
    }
};
