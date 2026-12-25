<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'scope_type',
        'scope_id',
        'salesperson_id',
        'calculation_basis',
        'rate_or_amount',
        'priority',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected $casts = [
        'scope_id' => 'integer',
        'salesperson_id' => 'integer',
        'rate_or_amount' => 'decimal:2',
        'priority' => 'integer',
        'starts_at' => 'date:Y-m-d',
        'ends_at' => 'date:Y-m-d',
        'is_active' => 'boolean',
    ];

    public function salesperson(): BelongsTo
    {
        return $this->belongsTo(Salesperson::class);
    }
}