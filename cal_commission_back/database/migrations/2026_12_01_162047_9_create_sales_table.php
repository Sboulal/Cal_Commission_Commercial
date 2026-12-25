<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       Schema::create('sales', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sales_period_id')->constrained('sales_periods')->restrictOnDelete();
    $table->date('sale_date');
    $table->foreignId('salesperson_id')->constrained('salespeople')->restrictOnDelete();
    $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
    $table->string('client_name');
    $table->string('invoice_ref')->nullable();
    $table->decimal('quantity', 12, 3);
    $table->decimal('unit_price_ht', 12, 2);
    $table->decimal('unit_cost_ht', 12, 2)->nullable();
    $table->decimal('total_ht', 12, 2);
    $table->string('status')->default('recorded'); // recorded, cancelled, adjusted
    $table->text('cancel_reason')->nullable();
    $table->foreignId('import_batch_id')->nullable()->constrained('import_batches')->nullOnDelete();
    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();

    $table->index(['sales_period_id', 'salesperson_id']);
    $table->index('sale_date');
    $table->index('status');
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
