<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_id',
        'current_price',
        'old_price',
        'purchase_url',
        'installment_count',
        'installment_is_interest_free',
        'installment_amount',
    ];

    protected function casts(): array
    {
        return [
            'current_price' => 'decimal:2',
            'old_price' => 'decimal:2',
            'installment_count' => 'integer',
            'installment_is_interest_free' => 'boolean',
            'installment_amount' => 'decimal:2',
        ];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
