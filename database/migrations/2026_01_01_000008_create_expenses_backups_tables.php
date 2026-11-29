<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->nullable()->unique();
            $table->date('date');
            $table->foreignId('expense_category_id')->constrained('expense_categories');
            $table->foreignId('expense_subcategory_id')->nullable()->constrained('expense_subcategories')->nullOnDelete();
            $table->string('description');
            $table->decimal('amount', 15, 2);          // HT
            $table->decimal('vat_amount', 15, 2)->default(0);
            $table->decimal('total', 15, 2);           // amount + vat
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->foreignId('treasury_account_id')->constrained('treasury_accounts');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('payee')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('draft'); // draft | posted | reversed
            $table->timestamp('posted_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->text('reverse_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'date']);
            $table->index(['expense_category_id', 'date']);
        });

        Schema::create('expense_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->constrained('expenses')->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->timestamps();
        });

        Schema::create('backup_logs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20); // manual | scheduled | pre_restore | restore
            $table->string('filename')->nullable();
            $table->string('path')->nullable();
            $table->json('copies')->nullable(); // external / cloud-sync destinations written
            $table->unsignedBigInteger('size')->default(0);
            $table->string('checksum', 64)->nullable();
            $table->string('status', 20); // success | failed | verified
            $table->text('message')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_logs');
        Schema::dropIfExists('expense_attachments');
        Schema::dropIfExists('expenses');
    }
};
