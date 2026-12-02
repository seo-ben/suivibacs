<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TubDelivery extends Model
{
    protected $fillable = [
        'tub_order_id',
        'delivered_at',
        'notes',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'delivered_at' => 'date',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(TubOrder::class, 'tub_order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(TubDeliveryItem::class);
    }

    public function getTotalQuantityAttribute(): int
    {
        return (int) $this->items->sum('quantity_delivered');
    }
}
