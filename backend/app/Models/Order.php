<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'user_id', 'order_number', 'invoice_number', 'subtotal', 'shipping_cost', 'total',
    'status', 'shipping_mode', 'chargeable_weight_gram', 'tracking_number', 'courier_name',
    'receipt_image', 'shipping_name', 'shipping_phone', 'shipping_address',
    'shipping_city', 'shipping_postal_code', 'notes', 'shipping_notes',
])]
class Order extends Model
{
    use HasFactory;

    protected $appends = ['receipt_image_url'];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'chargeable_weight_gram' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (empty($order->order_number)) {
                $order->order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(Str::random(6));
            }
            if (empty($order->invoice_number)) {
                $order->invoice_number = self::generateInvoiceNumber();
            }
        });
    }

    public static function generateInvoiceNumber(): string
    {
        $prefix = 'INV/' . date('Ym') . '/';
        $latest = static::where('invoice_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('invoice_number');

        $seq = 1;
        if ($latest && preg_match('#/(\d+)$#', $latest, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $exists = static::where('invoice_number', $candidate)->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function isPaid(): bool
    {
        return in_array($this->status, ['paid', 'processing', 'shipped', 'delivered']);
    }

    public function isAwaitingShippingQuote(): bool
    {
        return $this->status === 'awaiting_shipping_quote';
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending', 'awaiting_shipping_quote']);
    }

    public function getReceiptImageUrlAttribute(): ?string
    {
        if (!$this->receipt_image) {
            return null;
        }

        if (str_starts_with($this->receipt_image, 'http://') || str_starts_with($this->receipt_image, 'https://')) {
            return $this->receipt_image;
        }

        return asset('storage/' . ltrim($this->receipt_image, '/'));
    }
}
