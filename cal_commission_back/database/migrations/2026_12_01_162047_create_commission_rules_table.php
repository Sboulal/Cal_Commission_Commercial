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
       Schema::create('commission_rules', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('scope_type'); // global, family, product, salesperson_product
    $table->unsignedBigInteger('scope_id')->nullable(); // product_family_id or product_id
    $table->foreignId('salesperson_id')->nullable()->constrained('salespeople')->nullOnDelete();
    $table->string('calculation_basis')->default('revenue_ht'); // revenue_ht, margin, quantity
    $table->decimal('rate_or_amount', 10, 4);
    $table->integer('priority')->default(100);
    $table->date('starts_at');
    $table->date('ends_at')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();

    $table->index(['is_active', 'starts_at', 'ends_at', 'priority']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commission_rules');
    }
};
