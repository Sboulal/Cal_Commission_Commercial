<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_family_id',
        'sku',
        'name',
        'reference_price_ht',
        'reference_cost_ht',
        'rotation_level',
        'margin_level',
        'default_commission_rate',
        'is_active',
    ];

    protected $casts = [
        'reference_price_ht' => 'decimal:2',
        'reference_cost_ht' => 'decimal:2',
        'default_commission_rate' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function family(): BelongsTo
    {
        return $this->belongsTo(ProductFamily::class, 'product_family_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}