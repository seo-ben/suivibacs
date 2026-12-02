<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TubDeliveryItem extends Model
{
    protected $fillable = [
        'tub_delivery_id',
        'tub_order_item_id',
        'quantity_delivered',
    ];

    protected function casts(): array
    {
        return [
            'quantity_delivered' => 'integer',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(TubDelivery::class, 'tub_delivery_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(TubOrderItem::class, 'tub_order_item_id');
    }
}
