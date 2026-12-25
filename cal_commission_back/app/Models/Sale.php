<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'sales_period_id',
        'sale_date',
        'salesperson_id',
        'product_id',
        'client_name',
        'invoice_ref',
        'quantity',
        'unit_price_ht',
        'unit_cost_ht',
        'total_ht',
        'status',
        'cancel_reason',
        'import_batch_id',
        'created_by',
    ];

    protected $casts = [
        'sale_date' => 'date',
        'quantity' => 'decimal:2',
        'unit_price_ht' => 'decimal:2',
        'unit_cost_ht' => 'decimal:2',
        'total_ht' => 'decimal:2',
    ];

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

    public function commission(): HasOne
    {
        return $this->hasOne(Commission::class);
    }
}