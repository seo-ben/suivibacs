<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TubOrderItem extends Model
{
    protected $fillable = [
        'tub_order_id',
        'flavor',
        'quantity_ordered',
        'kg_per_tub',
    ];

    protected function casts(): array
    {
        return [
            'quantity_ordered' => 'integer',
            'kg_per_tub' => 'float',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(TubOrder::class, 'tub_order_id');
    }

    public function deliveryItems(): HasMany
    {
        return $this->hasMany(TubDeliveryItem::class);
    }

    public function getQuantityDeliveredAttribute(): int
    {
        if ($this->relationLoaded('deliveryItems')) {
            return (int) $this->deliveryItems->sum('quantity_delivered');
        }

        return (int) $this->deliveryItems()->sum('quantity_delivered');
    }

    public function getQuantityRemainingAttribute(): int
    {
        return max(0, $this->quantity_ordered - $this->quantity_delivered);
    }
}
