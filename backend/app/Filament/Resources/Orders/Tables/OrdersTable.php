<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'payment', 'items']))
            ->actionsColumnLabel('Aksi')
            ->columns([
                TextColumn::make('order_number')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable()
                    ->copyMessage('Nomor pesanan disalin!')
                    ->description(fn (Order $record): string => trim(($record->invoice_number ? $record->invoice_number . ' • ' : '') . $record->items->count() . ' produk'))
                    ->label('No. Pesanan / Invoice'),

                TextColumn::make('shipping_name')
                    ->searchable()
                    ->description(fn (Order $record): string => $record->shipping_phone ?? '-')
                    ->label('Penerima & Kontak'),

                TextColumn::make('total')
                    ->money('IDR')
                    ->sortable()
                    ->weight('bold')
                    ->label('Total Tagihan'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'awaiting_shipping_quote' => 'info',
                        'pending' => 'warning',
                        'paid' => 'success',
                        'processing' => 'info',
                        'shipped' => 'primary',
                        'delivered' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'awaiting_shipping_quote' => 'Menunggu Ongkir Kargo',
                        'pending' => 'Pending',
                        'paid' => 'Paid',
                        'processing' => 'Processing',
                        'shipped' => 'Shipped',
                        'delivered' => 'Delivered',
                        'cancelled' => 'Cancelled',
                        default => $state,
                    })
                    ->label('Status Pesanan'),

                TextColumn::make('courier_name')
                    ->label('Kurir & Resi')
                    ->placeholder('Belum dikirim')
                    ->description(fn (Order $record): string => $record->tracking_number ? 'No. Resi: ' . $record->tracking_number : '-')
                    ->icon(fn (Order $record): ?string => $record->receipt_image ? 'heroicon-m-photo' : null)
                    ->iconColor('success')
                    ->tooltip(fn (Order $record): ?string => $record->receipt_image ? 'Foto bukti resi tersedia' : null)
                    ->searchable(['courier_name', 'tracking_number']),

                TextColumn::make('payment.payment_type')
                    ->badge()
                    ->color('gray')
                    ->placeholder('Belum bayar')
                    ->label('Metode Bayar'),

                TextColumn::make('created_at')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->label('Waktu Masuk'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Filter Status')
                    ->options([
                        'awaiting_shipping_quote' => 'Menunggu Ongkir Kargo',
                        'pending' => 'Pending',
                        'paid' => 'Paid',
                        'processing' => 'Processing',
                        'shipped' => 'Shipped',
                        'delivered' => 'Delivered',
                        'cancelled' => 'Cancelled',
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('set_cargo_quote')
                        ->label('Tetapkan Ongkir Kargo & Kirim Invoice')
                        ->icon('heroicon-m-calculator')
                        ->color('warning')
                        ->visible(fn (Order $record): bool => $record->status === 'awaiting_shipping_quote')
                        ->modalHeading('Tetapkan Ongkir Kargo & Kirim Invoice')
                        ->modalDescription('Masukkan ekspedisi kargo, nominal ongkir final, dan catatan. Status otomatis berubah ke Pending dan email invoice dikirim ke pembeli.')
                        ->modalSubmitActionLabel('Simpan & Kirim Invoice')
                        ->form([
                            TextInput::make('courier_name')
                                ->label('Nama Ekspedisi / Kargo')
                                ->placeholder('Contoh: Indah Cargo / JNE JTR / Sentral Cargo')
                                ->required(),
                            TextInput::make('shipping_cost')
                                ->label('Nominal Ongkir Final')
                                ->numeric()
                                ->minValue(0)
                                ->prefix('Rp')
                                ->required(),
                            Textarea::make('shipping_notes')
                                ->label('Catatan Ongkir / Pengiriman (Opsional)')
                                ->rows(2)
                                ->placeholder('Contoh: Packing kayu termasuk, estimasi tiba 4-6 hari kerja'),
                        ])
                        ->action(function (array $data, Order $record, OrderService $orderService) {
                            $orderService->setCargoShippingQuote(
                                $record,
                                (string) $data['courier_name'],
                                (float) $data['shipping_cost'],
                                $data['shipping_notes'] ?? null
                            );

                            Notification::make()
                                ->title('Ongkir Kargo Ditetapkan')
                                ->body("Invoice #{$record->invoice_number} siap dibayar dan notifikasi email telah dikirim.")
                                ->success()
                                ->send();
                        }),

                    Action::make('download_invoice_pdf')
                        ->label('Download Invoice PDF')
                        ->icon('heroicon-m-document-arrow-down')
                        ->color('success')
                        ->url(fn (Order $record): string => route('admin.orders.invoice-pdf', $record))
                        ->openUrlInNewTab(),

                    Action::make('print_invoice')
                        ->label('Cetak Invoice')
                        ->icon('heroicon-m-printer')
                        ->color('info')
                        ->url(fn (Order $record): string => route('admin.orders.invoice', $record))
                        ->openUrlInNewTab(),

                    Action::make('mark_shipped')
                        ->label('Kirim Pesanan')
                        ->icon('heroicon-m-truck')
                        ->color('primary')
                        ->visible(fn (Order $record): bool => in_array($record->status, ['paid', 'processing']))
                        ->modalIcon('heroicon-o-truck')
                        ->modalIconColor('primary')
                        ->modalHeading('Kirim Pesanan Ini?')
                        ->modalDescription('Masukkan nama kurir, nomor resi, dan upload foto bukti resi (opsional).')
                        ->modalSubmitActionLabel('Kirim Pesanan')
                        ->modalCancelActionLabel('Batal')
                        ->form([
                            \Filament\Forms\Components\TextInput::make('courier_name')
                                ->label('Nama Kurir')
                                ->placeholder('JNE / J&T / GoSend')
                                ->required(),
                            \Filament\Forms\Components\TextInput::make('tracking_number')
                                ->label('Nomor Resi')
                                ->placeholder('Masukkan nomor resi pengiriman')
                                ->required(),
                            \Filament\Forms\Components\FileUpload::make('receipt_image')
                                ->label('Foto Bukti Resi (Opsional)')
                                ->image()
                                ->maxSize(10240)
                                ->disk('public')
                                ->directory('receipts')
                                ->visibility('public')
                                ->helperText('Format: JPG, PNG, WEBP. Maksimal 10 MB.'),
                        ])
                        ->action(function (array $data, Order $record) {
                            $updateData = [
                                'status' => 'shipped',
                                'courier_name' => $data['courier_name'],
                                'tracking_number' => $data['tracking_number'],
                            ];

                            if (!empty($data['receipt_image'])) {
                                $updateData['receipt_image'] = $data['receipt_image'];
                            }

                            // Updating record triggers OrderObserver which dispatches OrderShippedMail automatically
                            $record->update($updateData);

                            Notification::make()
                                ->title('Pesanan Telah Dikirim')
                                ->body("Status pesanan #{$record->order_number} berhasil diubah ke Shipped.")
                                ->success()
                                ->send();
                        }),

                    EditAction::make()
                        ->label('Lihat & Ubah Detail'),
                ])
                ->tooltip('Menu Aksi')
                ->icon('heroicon-m-ellipsis-vertical')
                ->color('gray'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
