<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('set_cargo_quote')
                ->label('Tetapkan Ongkir Kargo & Kirim Invoice')
                ->icon('heroicon-m-calculator')
                ->color('warning')
                ->visible(fn (): bool => $this->record->status === 'awaiting_shipping_quote')
                ->modalHeading('Tetapkan Ongkir Kargo & Kirim Invoice')
                ->modalDescription('Status otomatis berubah ke Pending (siap dibayar) dan email invoice dikirim ke pembeli.')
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
                        ->rows(2),
                ])
                ->action(function (array $data, OrderService $orderService) {
                    /** @var Order $order */
                    $order = $this->record;
                    $orderService->setCargoShippingQuote(
                        $order,
                        (string) $data['courier_name'],
                        (float) $data['shipping_cost'],
                        $data['shipping_notes'] ?? null
                    );

                    $this->refreshFormData(['status', 'courier_name', 'shipping_cost', 'total', 'shipping_notes']);

                    Notification::make()
                        ->title('Ongkir Kargo Ditetapkan')
                        ->body("Invoice #{$order->invoice_number} siap dibayar dan notifikasi email telah dikirim.")
                        ->success()
                        ->send();
                }),

            Action::make('download_invoice_pdf')
                ->label('Download Invoice PDF')
                ->icon('heroicon-m-document-arrow-down')
                ->color('success')
                ->url(fn (): string => route('admin.orders.invoice-pdf', $this->record))
                ->openUrlInNewTab(),

            DeleteAction::make(),
        ];
    }
}
