<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TubOrder extends Model
{
    public const PAYMENT_METHODS = [
        'especes' => 'Espèces',
        'carte_bancaire' => 'Carte bancaire',
        'mixx' => 'Mixx',
        'flooz' => 'Flooz',
    ];

    protected $fillable = [
        'order_number',
        'client_name',
        'ordered_at',
        'is_paid',
        'payment_method',
        'amount_fcfa',
        'ticket_number',
        'notes',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'order_number' => 'integer',
            'ordered_at' => 'date',
            'is_paid' => 'boolean',
            'amount_fcfa' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(TubOrderItem::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(TubDelivery::class)->orderByDesc('delivered_at')->orderByDesc('id');
    }

    public function getTotalOrderedAttribute(): int
    {
        return (int) $this->items->sum('quantity_ordered');
    }

    public function getTotalDeliveredAttribute(): int
    {
        return (int) $this->items->sum(fn (TubOrderItem $item) => $item->quantity_delivered);
    }

    public function getTotalRemainingAttribute(): int
    {
        return max(0, $this->total_ordered - $this->total_delivered);
    }

    public function getIsSettledAttribute(): bool
    {
        return $this->total_remaining === 0 && $this->total_ordered > 0;
    }

    public function getPaymentMethodLabelAttribute(): ?string
    {
        if (!$this->payment_method) {
            return null;
        }

        return self::PAYMENT_METHODS[$this->payment_method] ?? $this->payment_method;
    }
}
