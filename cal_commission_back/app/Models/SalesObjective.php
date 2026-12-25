<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesObjective extends Model
{
    protected $fillable = [
        'sales_period_id',
        'salesperson_id',
        'metric_type',
        'product_id',
        'target_value',
        'bonus_type',
        'bonus_value',
    ];

    protected function casts(): array
    {
        return [
            'target_value' => 'decimal:2',
            'bonus_value' => 'decimal:2',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(SalesPeriod::class, 'sales_period_id');
    }

    public function salesperson(): BelongsTo
    {
        return $this->belongsTo(Salesperson::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(CommissionAdjustment::class);
    }
}