<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class OrdersChartWidget extends ChartWidget
{
    protected ?string $heading = 'Tren Penjualan Grosir';

    protected ?string $description = 'Perbandingan omzet lunas (ribu Rp) dan jumlah pesanan masuk.';

    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'xl' => 7,
    ];

    protected static ?int $sort = 2;

    protected ?string $maxHeight = '290px';

    public ?string $filter = '7';

    protected function getFilters(): ?array
    {
        return [
            '7' => '7 Hari Terakhir',
            '30' => '30 Hari Terakhir',
        ];
    }

    protected function getData(): array
    {
        $totalDays = $this->filter === '30' ? 30 : 7;
        $days = collect(range($totalDays - 1, 0))->map(fn (int $offset) => Carbon::now()->subDays($offset));

        $labels = [];
        $ordersCount = [];
        $revenueData = [];

        foreach ($days as $day) {
            $date = $day->format('Y-m-d');
            $labels[] = $day->translatedFormat($totalDays === 30 ? 'd/m' : 'd M');

            $ordersCount[] = Order::whereDate('created_at', $date)->count();

            $revenue = (float) Order::whereDate('created_at', $date)
                ->whereIn('status', ['paid', 'processing', 'shipped', 'delivered'])
                ->sum('total');

            $revenueData[] = (int) round($revenue / 1000);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Omzet Lunas (Ribu Rp)',
                    'data' => $revenueData,
                    'borderColor' => '#1D4ED8',
                    'backgroundColor' => 'rgba(29, 78, 216, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                    'pointRadius' => $totalDays === 30 ? 2 : 4,
                    'pointBackgroundColor' => '#1D4ED8',
                ],
                [
                    'label' => 'Jumlah Pesanan',
                    'data' => $ordersCount,
                    'borderColor' => '#D97706',
                    'backgroundColor' => 'rgba(217, 119, 6, 0.12)',
                    'fill' => false,
                    'tension' => 0.35,
                    'pointRadius' => $totalDays === 30 ? 2 : 4,
                    'pointBackgroundColor' => '#D97706',
                    'yAxisID' => 'yOrders',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'interaction' => [
                'mode' => 'index',
                'intersect' => false,
            ],
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'position' => 'left',
                    'title' => [
                        'display' => true,
                        'text' => 'Ribu Rp',
                    ],
                ],
                'yOrders' => [
                    'beginAtZero' => true,
                    'position' => 'right',
                    'grid' => [
                        'drawOnChartArea' => false,
                    ],
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
