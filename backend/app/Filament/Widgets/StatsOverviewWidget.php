<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Order;
use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 1;

    protected function getColumns(): int | array
    {
        return [
            'default' => 1,
            'sm' => 2,
            'xl' => 4,
        ];
    }

    protected function getStats(): array
    {
        $paidStatuses = ['paid', 'processing', 'shipped', 'delivered'];

        $totalRevenue = (float) Order::whereIn('status', $paidStatuses)->sum('total');
        $awaitingQuoteCount = Order::where('status', 'awaiting_shipping_quote')->count();
        $toProcessCount = Order::whereIn('status', ['paid', 'processing'])->count();
        $activeProductsCount = Product::where('is_active', true)->count();
        $lowStockCount = Product::where('is_active', true)->where('stock', '<=', 10)->count();

        $revenueTrend = [];
        $ordersTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i)->format('Y-m-d');
            $revenueTrend[] = (int) round(
                Order::whereDate('created_at', $day)
                    ->whereIn('status', $paidStatuses)
                    ->sum('total') / 1000
            );
            $ordersTrend[] = Order::whereDate('created_at', $day)->count();
        }

        $todayRevenue = (float) Order::whereDate('created_at', now()->toDateString())
            ->whereIn('status', $paidStatuses)
            ->sum('total');

        return [
            Stat::make('Omzet Pesanan Lunas', 'Rp ' . number_format($totalRevenue, 0, ',', '.'))
                ->description(
                    $todayRevenue > 0
                        ? 'Hari ini: Rp ' . number_format($todayRevenue, 0, ',', '.')
                        : 'Akumulasi order terbayar'
                )
                ->descriptionIcon('heroicon-m-banknotes')
                ->chart($revenueTrend)
                ->color('success'),

            Stat::make('Butuh Konfirmasi Ongkir', (string) $awaitingQuoteCount)
                ->description(
                    $awaitingQuoteCount > 0
                        ? 'Klik untuk tetapkan ongkir kargo'
                        : 'Tidak ada antrean kargo'
                )
                ->descriptionIcon('heroicon-m-truck')
                ->color($awaitingQuoteCount > 0 ? 'warning' : 'gray')
                ->url(OrderResource::getUrl('index') . '?tab=awaiting_quote'),

            Stat::make('Perlu Diproses / Dikirim', (string) $toProcessCount)
                ->description(
                    $toProcessCount > 0
                        ? 'Pesanan lunas siap packing & resi'
                        : 'Semua order sudah terkirim'
                )
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->chart($ordersTrend)
                ->color($toProcessCount > 0 ? 'primary' : 'gray')
                ->url(OrderResource::getUrl('index') . '?tab=to_process'),

            Stat::make('Produk Aktif', (string) $activeProductsCount)
                ->description(
                    $lowStockCount > 0
                        ? "{$lowStockCount} SKU stok menipis (<= 10)"
                        : 'Seluruh stok aman'
                )
                ->descriptionIcon($lowStockCount > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-cube')
                ->color($lowStockCount > 0 ? 'warning' : 'info')
                ->url(ProductResource::getUrl('index')),
        ];
    }
}
