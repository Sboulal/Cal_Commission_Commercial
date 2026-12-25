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
       Schema::create('sales_periods', function (Blueprint $table) {
    $table->id();
    $table->unsignedSmallInteger('year');
    $table->unsignedTinyInteger('month');
    $table->string('label'); // ex: 2026-12
    $table->string('status')->default('draft'); // draft, under_review, validated
    $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('validated_at')->nullable();
    $table->timestamps();

    $table->unique(['year', 'month']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_periods');
    }
};
