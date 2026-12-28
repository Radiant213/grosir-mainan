<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use UnitEnum;

class WholesaleSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';
    protected static ?string $navigationLabel = 'Pengaturan Grosir & Ongkir';
    protected static ?string $title = 'Pengaturan Grosir, Ongkir & WhatsApp';
    protected static ?string $slug = 'wholesale-settings';
    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan Sistem';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.pages.wholesale-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'wholesale_price_visibility' => (string) Setting::getValue('wholesale_price_visibility', 'public'),
            'enforce_moq' => (bool) Setting::getValue('enforce_moq', false),
            'enable_cargo_quote' => (bool) Setting::getValue('enable_cargo_quote', true),
            'cargo_quote_threshold_kg' => (float) Setting::getValue('cargo_quote_threshold_kg', 30),
            'store_origin_postal_code' => (string) Setting::getValue('store_origin_postal_code', ''),
            'store_origin_area_id' => (string) Setting::getValue('store_origin_area_id', ''),
            'shipping_rate_regular' => (float) Setting::getValue('shipping_rate_regular', 0),
            'shipping_rate_express' => (float) Setting::getValue('shipping_rate_express', 0),
            'whatsapp_admin_number' => (string) Setting::getValue('whatsapp_admin_number', ''),
            'enable_whatsapp_checkout' => (bool) Setting::getValue('enable_whatsapp_checkout', true),
            'enable_catalog_download' => (bool) Setting::getValue('enable_catalog_download', true),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Pengaturan Toko Grosir')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Aturan Grosir')
                            ->icon('heroicon-o-tag')
                            ->schema([
                                Section::make('Visibilitas Harga & MOQ')
                                    ->description('Kontrol aturan tampilan harga bertingkat dan minimum pembelian secara mandiri.')
                                    ->schema([
                                        Select::make('wholesale_price_visibility')
                                            ->label('Visibilitas Harga Grosir')
                                            ->options([
                                                'public' => 'Publik — Semua pengunjung bisa melihat tier harga grosir',
                                                'auth_only' => 'Wajib Login — Tier harga grosir hanya tampil setelah login',
                                            ])
                                            ->default('public')
                                            ->required(),

                                        Toggle::make('enforce_moq')
                                            ->label('Wajibkan Minimum Order (MOQ)')
                                            ->helperText('Jika mati, pembeli tetap boleh membeli 1 pcs meski produk memiliki MOQ > 1.')
                                            ->onColor('success'),

                                        Toggle::make('enable_catalog_download')
                                            ->label('Aktifkan Download Katalog Grosir (PDF / Excel)')
                                            ->helperText('Tampilkan tombol download katalog di Beranda dan halaman Katalog.')
                                            ->onColor('success'),
                                    ]),
                            ]),

                        Tab::make('Pengiriman & Kargo')
                            ->icon('heroicon-o-truck')
                            ->schema([
                                Section::make('Opsi Ongkir Kargo')
                                    ->schema([
                                        Toggle::make('enable_cargo_quote')
                                            ->label('Aktifkan Konfirmasi Ongkir Kargo')
                                            ->helperText('Izinkan pembeli meminta penawaran ongkir kargo saat checkout.')
                                            ->onColor('success'),

                                        TextInput::make('cargo_quote_threshold_kg')
                                            ->label('Batas Berat Saran Kargo')
                                            ->numeric()
                                            ->minValue(1)
                                            ->suffix('kg')
                                            ->default(30)
                                            ->helperText('Pesanan di atas berat ini otomatis disarankan memakai konfirmasi ongkir kargo.'),
                                    ]),

                                Section::make('Lokasi Gudang Asal & Tarif Dasar')
                                    ->schema([
                                        Grid::make(2)->schema([
                                            TextInput::make('store_origin_postal_code')
                                                ->label('Kode Pos Gudang Asal')
                                                ->placeholder('Contoh: 11220')
                                                ->maxLength(10),

                                            TextInput::make('store_origin_area_id')
                                                ->label('Area ID Gudang Asal')
                                                ->placeholder('ID area ekspedisi (opsional)')
                                                ->maxLength(100),
                                        ]),
                                        Grid::make(2)->schema([
                                            TextInput::make('shipping_rate_regular')
                                                ->label('Tarif Reguler Default')
                                                ->numeric()
                                                ->minValue(0)
                                                ->prefix('Rp'),

                                            TextInput::make('shipping_rate_express')
                                                ->label('Tarif Express Default')
                                                ->numeric()
                                                ->minValue(0)
                                                ->prefix('Rp'),
                                        ]),
                                    ]),
                            ]),

                        Tab::make('Checkout WhatsApp')
                            ->icon('heroicon-o-chat-bubble-left-right')
                            ->schema([
                                Section::make('Integrasi Order WhatsApp')
                                    ->schema([
                                        Toggle::make('enable_whatsapp_checkout')
                                            ->label('Aktifkan Checkout via WhatsApp')
                                            ->onColor('success'),

                                        TextInput::make('whatsapp_admin_number')
                                            ->label('Nomor WhatsApp Admin')
                                            ->placeholder('Contoh: 6281234567890')
                                            ->helperText('Gunakan format internasional tanpa tanda + (contoh: 6281234567890).')
                                            ->maxLength(30),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $schema = [
            'wholesale_price_visibility' => ['label' => 'Visibilitas Harga Grosir (public / auth_only)', 'type' => 'text', 'group' => 'wholesale'],
            'enforce_moq' => ['label' => 'Wajibkan Minimum Order (MOQ)', 'type' => 'boolean', 'group' => 'wholesale'],
            'enable_cargo_quote' => ['label' => 'Aktifkan Konfirmasi Ongkir Kargo', 'type' => 'boolean', 'group' => 'shipping'],
            'cargo_quote_threshold_kg' => ['label' => 'Batas Berat Saran Kargo (kg)', 'type' => 'number', 'group' => 'shipping'],
            'store_origin_postal_code' => ['label' => 'Kode Pos Gudang Asal', 'type' => 'text', 'group' => 'shipping'],
            'store_origin_area_id' => ['label' => 'Area ID Gudang Asal', 'type' => 'text', 'group' => 'shipping'],
            'shipping_rate_regular' => ['label' => 'Tarif Reguler Default', 'type' => 'number', 'group' => 'shipping'],
            'shipping_rate_express' => ['label' => 'Tarif Express Default', 'type' => 'number', 'group' => 'shipping'],
            'whatsapp_admin_number' => ['label' => 'Nomor WhatsApp Admin', 'type' => 'text', 'group' => 'whatsapp'],
            'enable_whatsapp_checkout' => ['label' => 'Aktifkan Checkout via WhatsApp', 'type' => 'boolean', 'group' => 'whatsapp'],
            'enable_catalog_download' => ['label' => 'Aktifkan Download Katalog Grosir (PDF/Excel)', 'type' => 'boolean', 'group' => 'wholesale'],
        ];

        foreach ($schema as $key => $meta) {
            $raw = $state[$key] ?? '';
            $value = $meta['type'] === 'boolean'
                ? ($raw ? '1' : '0')
                : (string) ($raw ?? '');

            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'label' => $meta['label'],
                    'value' => $value,
                    'type' => $meta['type'],
                    'group' => $meta['group'],
                ]
            );
        }

        Notification::make()
            ->title('Pengaturan Grosir Disimpan')
            ->body('Semua perubahan toggle grosir, pengiriman kargo, dan WhatsApp sudah aktif.')
            ->success()
            ->send();
    }
}
