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
       Schema::create('products', function (Blueprint $table) {
    $table->id();
    $table->foreignId('product_family_id')->nullable()->constrained('product_families')->nullOnDelete();
    $table->string('sku')->unique();
    $table->string('name');
    $table->decimal('reference_price_ht', 12, 2);
    $table->decimal('reference_cost_ht', 12, 2)->nullable();
    $table->string('rotation_level')->nullable(); // high, medium, low
    $table->string('margin_level')->nullable();   // high, medium, low
    $table->decimal('default_commission_rate', 6, 2)->default(0);
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
