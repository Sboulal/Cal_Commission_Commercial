<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesPeriod extends Model
{
    use HasFactory;

    public function isValidated(): bool
{
    return $this->status === 'validated';
}
}
