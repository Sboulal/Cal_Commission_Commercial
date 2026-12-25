<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Commission extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'sales_period_id',
        'salesperson_id',
        'commission_rule_id',
        'basis_used',
        'base_amount',
        'rate_applied',
        'commission_amount',
        'is_locked',
    ];
}