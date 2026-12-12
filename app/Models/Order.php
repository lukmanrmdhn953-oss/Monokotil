<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = ['pending', 'processing', 'manual_review'];

    public const PAYMENT_STATUSES = ['pending', 'paid', 'failed', 'expired', 'refunded'];

    protected $fillable = [
        'order_number', 'user_id', 'guest_access_token_hash', 'recipient_name',
        'phone', 'full_address', 'district', 'city', 'province', 'postal_code',
        'address_note', 'shipping_origin', 'shipping_service', 'subtotal',
        'shipping_cost', 'total', 'status', 'payment_status', 'midtrans_snap_token',
        'midtrans_transaction_id', 'midtrans_transaction_status', 'payment_type',
        'shipping_courier_code', 'shipping_courier_name', 'shipping_service_code',
        'shipping_duration', 'shipping_quote_id', 'stock_processed_at',
        'stock_processing_status', 'stock_processing_error',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'stock_processed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function paymentEvents(): HasMany
    {
        return $this->hasMany(PaymentEvent::class);
    }
}
