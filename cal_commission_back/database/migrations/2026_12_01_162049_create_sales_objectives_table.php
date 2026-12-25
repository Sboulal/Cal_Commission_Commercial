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
       Schema::create('sales_objectives', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sales_period_id')->constrained('sales_periods')->cascadeOnDelete();
    $table->foreignId('salesperson_id')->constrained('salespeople')->cascadeOnDelete();
    $table->string('metric_type'); // revenue_ht, margin, quantity, product_quantity, new_clients
    $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
    $table->decimal('target_value', 12, 2);
    $table->string('bonus_type')->default('fixed'); // fixed, percentage_of_commissions
    $table->decimal('bonus_value', 12, 2);
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_objectives');
    }
};
