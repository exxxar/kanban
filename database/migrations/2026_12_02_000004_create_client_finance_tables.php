<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('payer', ['client', 'company']);
            $table->decimal('amount', 14, 2);
            $table->date('paid_at');
            $table->string('method', 32)->default('bank_transfer');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['client_id', 'paid_at']);
        });

        Schema::create('client_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('number', 40)->unique();
            $table->string('recipient_name');
            $table->string('recipient_inn', 32)->nullable();
            $table->text('recipient_address')->nullable();
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->json('items');
            $table->decimal('subtotal', 14, 2);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->string('currency', 3)->default('RUB');
            $table->enum('status', ['draft', 'issued', 'paid', 'cancelled'])->default('issued');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['client_id', 'issue_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_invoices');
        Schema::dropIfExists('client_payments');
    }
};
