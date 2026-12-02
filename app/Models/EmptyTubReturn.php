<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmptyTubReturn extends Model
{
    protected $fillable = [
        'client_name',
        'returned_at',
        'quantity_returned',
        'kg_per_tub',
        'notes',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'returned_at' => 'date',
            'quantity_returned' => 'integer',
            'kg_per_tub' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
