<?php

namespace App\Services;

use App\Mail\ShippingQuoteReadyMail;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Shipping\ShippingRateService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderService
{
    public function __construct(
        protected CartService $cartService,
        protected MidtransService $midtransService,
        protected ?PricingService $pricingService = null,
        protected ?ShippingRateService $shippingRateService = null,
    ) {
        $this->pricingService ??= app(PricingService::class);
        $this->shippingRateService ??= app(ShippingRateService::class);
    }

    /**
     * Create order from user's cart.
     */
    public function createOrder(int $userId, array $shippingData): array
    {
        return DB::transaction(function () use ($userId, $shippingData) {
            $cart = Cart::where('user_id', $userId)
                ->with(['items.product.priceTiers', 'items.variant'])
                ->firstOrFail();

            if ($cart->items->isEmpty()) {
                throw new \Exception('Keranjang belanja kosong.');
            }

            // Validate stock availability, MOQ (when enabled), and resolve tiered unit prices
            $resolvedItems = [];
            $subtotal = 0;

            foreach ($cart->items as $item) {
                $availableStock = $item->variant ? $item->variant->stock : $item->product->stock;
                if ($item->quantity > $availableStock) {
                    throw new \Exception(
                        "Stok {$item->product->name} tidak mencukupi. Tersedia: {$availableStock}"
                    );
                }

                $this->pricingService->validateQuantityForMoq($item->product, (int) $item->quantity);

                $unitPrice = $this->pricingService->getEffectiveUnitPrice(
                    $item->product,
                    (int) $item->quantity,
                    $item->variant
                );
                $lineSubtotal = $unitPrice * $item->quantity;
                $subtotal += $lineSubtotal;

                $resolvedItems[] = [
                    'item' => $item,
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $weights = $this->shippingRateService->calculateChargeableWeightFromItems($cart->items);
            $shippingMode = ($shippingData['shipping_mode'] ?? 'auto_courier') === 'manual_cargo_quote'
                ? 'manual_cargo_quote'
                : 'auto_courier';
            $isCargoQuote = $shippingMode === 'manual_cargo_quote';

            $shippingCost = $isCargoQuote ? 0 : (float) ($shippingData['shipping_cost'] ?? 0);
            $status = $isCargoQuote ? 'awaiting_shipping_quote' : 'pending';
            $total = $subtotal + $shippingCost;

            // Create order
            $order = Order::create([
                'user_id' => $userId,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'total' => $total,
                'status' => $status,
                'shipping_mode' => $shippingMode,
                'chargeable_weight_gram' => $weights['chargeable_weight_gram'],
                'courier_name' => $shippingData['courier_name'] ?? null,
                'shipping_name' => $shippingData['shipping_name'],
                'shipping_phone' => $shippingData['shipping_phone'],
                'shipping_address' => $shippingData['shipping_address'],
                'shipping_city' => $shippingData['shipping_city'] ?? null,
                'shipping_postal_code' => $shippingData['shipping_postal_code'] ?? null,
                'notes' => $shippingData['notes'] ?? null,
                'shipping_notes' => $shippingData['shipping_notes'] ?? null,
            ]);

            // Create order items & reduce stock
            foreach ($resolvedItems as $resolved) {
                $item = $resolved['item'];
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'product_name' => $item->product->name,
                    'variant_name' => $item->variant?->name,
                    'product_price' => $resolved['unit_price'],
                    'quantity' => $item->quantity,
                    'subtotal' => $resolved['subtotal'],
                ]);

                // Reduce stock
                if ($item->variant) {
                    $item->variant->decrement('stock', $item->quantity);
                }
                $item->product->decrement('stock', $item->quantity);
                $item->product->increment('total_sold', $item->quantity);
            }

            // Clear cart
            $this->cartService->clearCart($userId);

            // Send order confirmation email
            try {
                Mail::to($order->user->email)->send(new \App\Mail\OrderConfirmationMail($order));
            } catch (\Throwable $e) {
                Log::warning('Failed sending order confirmation email: ' . $e->getMessage());
            }

            $order->load(['items', 'user']);
            $snapToken = null;

            // Only create Midtrans Snap token when shipping cost is finalized
            if (! $isCargoQuote) {
                $snapToken = $this->midtransService->createSnapToken($order);
            }

            return [
                'order' => $order->load(['items', 'payment']),
                'snap_token' => $snapToken,
            ];
        });
    }

    /**
     * Admin sets final cargo shipping cost, switches status to `pending`, and notifies buyer.
     */
    public function setCargoShippingQuote(
        Order $order,
        string $courierName,
        float $shippingCost,
        ?string $shippingNotes = null
    ): Order {
        $cost = max(0, $shippingCost);

        $order->update([
            'courier_name' => trim($courierName),
            'shipping_cost' => $cost,
            'total' => (float) $order->subtotal + $cost,
            'shipping_notes' => $shippingNotes !== null ? trim($shippingNotes) : $order->shipping_notes,
            'status' => 'pending',
        ]);

        $order->load(['items', 'payment', 'user']);

        if ($order->user && ! empty($order->user->email)) {
            try {
                Mail::to($order->user->email)->send(new ShippingQuoteReadyMail($order));
            } catch (\Throwable $e) {
                Log::warning('Failed sending shipping quote ready email: ' . $e->getMessage());
            }
        }

        return $order;
    }

    /**
     * Cancel an order.
     */
    public function cancelOrder(Order $order): Order
    {
        if (!$order->canBeCancelled()) {
            throw new \Exception('Order tidak dapat dibatalkan.');
        }

        DB::transaction(function () use ($order) {
            // Restore stock
            foreach ($order->items as $item) {
                if ($item->variant) {
                    $item->variant->increment('stock', $item->quantity);
                }
                if ($item->product) {
                    $item->product->increment('stock', $item->quantity);
                    $item->product->decrement('total_sold', $item->quantity);
                }
            }

            $order->update(['status' => 'cancelled']);

            if ($order->payment) {
                $order->payment->update(['status' => 'cancel']);
            }
        });

        return $order->fresh(['items', 'payment']);
    }
}
