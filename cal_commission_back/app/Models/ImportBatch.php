<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    protected $fillable = [
        'sales_period_id',
        'file_name',
        'total_rows',
        'imported_rows',
        'failed_rows',
        'errors_summary',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'errors_summary' => 'array',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(SalesPeriod::class, 'sales_period_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}