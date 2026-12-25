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
      Schema::create('commission_adjustments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sales_period_id')->constrained('sales_periods')->restrictOnDelete();
    $table->foreignId('salesperson_id')->constrained('salespeople')->restrictOnDelete();
    $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
    $table->foreignId('sales_objective_id')->nullable()->constrained('sales_objectives')->nullOnDelete();
    $table->string('type'); // cancellation_reversal, sale_correction, objective_bonus, manual_adjustment
    $table->decimal('amount', 12, 2);
    $table->text('reason');
    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
});

    }
    public function down(): void
    {
        Schema::dropIfExists('commission_adjustments');
    }
};
