<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Salesperson extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'full_name',
        'phone',
        'status',
        'hired_at',
    ];

    protected $casts = [
        'hired_at' => 'date:Y-m-d',
    ];

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function objectives(): HasMany
    {
        return $this->hasMany(SalesObjective::class);
    }
}