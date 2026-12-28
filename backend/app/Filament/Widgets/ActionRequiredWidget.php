<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Order;
use App\Models\Product;
use Filament\Widgets\Widget;

class ActionRequiredWidget extends Widget
{
    protected string $view = 'filament.widgets.action-required-widget';

    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'xl' => 5,
    ];

    protected static ?int $sort = 3;

    public function getItems(): array
    {
        $items = [];

        $cargoOrders = Order::where('status', 'awaiting_shipping_quote')
            ->latest()
            ->limit(5)
            ->get();

        foreach ($cargoOrders as $order) {
            $items[] = [
                'type' => 'cargo',
                'badge' => 'Ongkir Kargo',
                'badge_color' => 'amber',
                'title' => $order->order_number,
                'subtitle' => trim(($order->shipping_name ?: 'Pembeli') . ' • Rp ' . number_format((float) $order->subtotal, 0, ',', '.')),
                'action_label' => 'Tetapkan Ongkir',
                'url' => OrderResource::getUrl('edit', ['record' => $order]),
            ];
        }

        $remaining = 5 - count($items);
        if ($remaining > 0) {
            $lowStockProducts = Product::where('is_active', true)
                ->where('stock', '<=', 10)
                ->orderBy('stock')
                ->limit($remaining)
                ->get();

            foreach ($lowStockProducts as $product) {
                $items[] = [
                    'type' => 'stock',
                    'badge' => $product->stock <= 0 ? 'Stok Habis' : "Sisa {$product->stock}",
                    'badge_color' => $product->stock <= 0 ? 'rose' : 'amber',
                    'title' => $product->name,
                    'subtitle' => 'SKU: ' . ($product->sku ?: '-') . ' • Perlu restok gudang',
                    'action_label' => 'Update Stok',
                    'url' => ProductResource::getUrl('edit', ['record' => $product]),
                ];
            }
        }

        return $items;
    }
}
