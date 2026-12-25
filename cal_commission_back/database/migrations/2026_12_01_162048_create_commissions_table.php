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
       Schema::create('commissions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sales_period_id')->constrained('sales_periods')->cascadeOnDelete();
    $table->foreignId('sale_id')->unique()->constrained('sales')->cascadeOnDelete();
    $table->foreignId('salesperson_id')->constrained('salespeople')->restrictOnDelete();
    $table->foreignId('commission_rule_id')->nullable()->constrained('commission_rules')->nullOnDelete();
    $table->string('basis_used'); // revenue_ht, margin, quantity
    $table->decimal('base_amount', 12, 2);
    $table->decimal('rate_applied', 10, 4);
    $table->decimal('commission_amount', 12, 2);
    $table->boolean('is_locked')->default(false);
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commissions');
    }
};
