<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code', 40)->unique();
            $table->unsignedBigInteger('price');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table): void {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('transaction_date')->index();
            $table->unsignedInteger('total_quantity');
            $table->unsignedBigInteger('gross_amount');
            $table->string('payment_status', 20)->default('paid')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['transaction_date', 'payment_status']);
        });

        Schema::create('sale_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('ticket_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category_name_snapshot');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();
            $table->index(['ticket_category_id', 'sale_id']);
        });

        Schema::create('daily_operational_costs', function (Blueprint $table): void {
            $table->id();
            $table->date('expense_date')->index();
            $table->string('expense_type', 60);
            $table->unsignedBigInteger('amount');
            $table->string('description')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('financial_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('setting_key')->unique();
            $table->string('setting_value');
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('distribution_tariffs', function (Blueprint $table): void {
            $table->id();
            $table->string('recipient', 80)->index();
            $table->foreignId('ticket_category_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('tariff');
            $table->decimal('tax_rate', 5, 2)->default(10);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->unique(['recipient', 'ticket_category_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 80)->index();
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable()->index();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('distribution_tariffs');
        Schema::dropIfExists('financial_settings');
        Schema::dropIfExists('daily_operational_costs');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('ticket_categories');
    }
};
