<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestOrdersWidget extends BaseWidget
{
    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 4;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pesanan Terbaru')
            ->query(
                Order::query()->with(['user', 'payment', 'items'])->latest()->limit(6)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('order_number')
                    ->label('No. Order')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (Order $record): string => $record->invoice_number ?: ($record->items->count() . ' item')),

                TextColumn::make('shipping_name')
                    ->label('Pembeli')
                    ->description(fn (Order $record): string => $record->shipping_phone ?: ($record->user?->email ?? '-')),

                TextColumn::make('shipping_mode')
                    ->label('Jenis Ongkir')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'manual_cargo_quote' ? 'warning' : 'info')
                    ->formatStateUsing(fn (?string $state): string => $state === 'manual_cargo_quote' ? 'Kargo Manual' : 'Kurir'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'awaiting_shipping_quote' => 'warning',
                        'pending' => 'warning',
                        'paid' => 'info',
                        'processing' => 'primary',
                        'shipped' => 'primary',
                        'delivered' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'awaiting_shipping_quote' => 'Butuh Ongkir Kargo',
                        'pending' => 'Menunggu Bayar',
                        'paid' => 'Lunas (Siap Proses)',
                        'processing' => 'Sedang Dikemas',
                        'shipped' => 'Dikirim',
                        'delivered' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                        default => $state,
                    }),

                TextColumn::make('total')
                    ->label('Total')
                    ->money('IDR')
                    ->weight('bold')
                    ->alignEnd(),

                TextColumn::make('created_at')
                    ->label('Masuk')
                    ->dateTime('d M Y, H:i')
                    ->color('gray'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('Detail')
                    ->icon('heroicon-m-eye')
                    ->color('primary')
                    ->url(fn (Order $record): string => OrderResource::getUrl('edit', ['record' => $record])),

                Action::make('invoice_pdf')
                    ->label('Invoice PDF')
                    ->icon('heroicon-m-document-arrow-down')
                    ->color('gray')
                    ->url(fn (Order $record): string => route('admin.orders.invoice-pdf', $record))
                    ->openUrlInNewTab(),
            ]);
    }
}
