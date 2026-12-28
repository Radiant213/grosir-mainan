<?php

namespace App\Filament\Resources\Orders\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                // 1. Full-width Order Items Section
                Section::make('Daftar Produk yang Dipesan')
                    ->description('Rincian barang belanjaan customer pada pesanan ini')
                    ->schema([
                        ViewField::make('items_table')
                            ->view('filament.order-items-table'),
                    ]),

                // 2. Two-column bottom section
                Grid::make(2)
                    ->schema([
                        // Left: Status & Midtrans payment info
                        Section::make('Status & Pembayaran')
                            ->description('Status pemrosesan dan data gateway Midtrans')
                            ->schema([
                                Select::make('status')
                                    ->options([
                                        'awaiting_shipping_quote' => 'Menunggu Konfirmasi Ongkir Kargo',
                                        'pending' => 'Pending (Menunggu Pembayaran)',
                                        'paid' => 'Paid (Sudah Dibayar)',
                                        'processing' => 'Processing (Sedang Dikemas)',
                                        'shipped' => 'Shipped (Sedang Dikirim)',
                                        'delivered' => 'Delivered (Pesanan Selesai)',
                                        'cancelled' => 'Cancelled (Dibatalkan)',
                                    ])
                                    ->required()
                                    ->native(false)
                                    ->label('Status Pesanan'),

                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('invoice_number')
                                            ->label('Nomor Invoice')
                                            ->disabled()
                                            ->dehydrated(false),

                                        Select::make('shipping_mode')
                                            ->label('Mode Pengiriman')
                                            ->options([
                                                'auto_courier' => 'Ekspedisi Reguler / Kargo Otomatis',
                                                'manual_cargo_quote' => 'Konfirmasi Ongkir Kargo Manual',
                                            ])
                                            ->disabled()
                                            ->dehydrated(false),
                                    ]),

                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('shipping_cost')
                                            ->label('Ongkos Kirim Final')
                                            ->numeric()
                                            ->prefix('Rp'),

                                        TextInput::make('chargeable_weight_gram')
                                            ->label('Berat Tagih (Volumetrik/Aktual)')
                                            ->numeric()
                                            ->suffix('g')
                                            ->disabled()
                                            ->dehydrated(false),
                                    ]),

                                Textarea::make('shipping_notes')
                                    ->label('Catatan Ongkir / Kargo (Admin)')
                                    ->rows(2)
                                    ->placeholder('Contoh: Estimasi kargo 3-5 hari via Indah Cargo'),

                                TextInput::make('courier_name')
                                    ->label('Nama Kurir')
                                    ->placeholder('Misal: JNE, J&T, Sicepat')
                                    ->maxLength(255),

                                TextInput::make('tracking_number')
                                    ->label('Nomor Resi')
                                    ->placeholder('Masukkan nomor resi pengiriman')
                                    ->maxLength(255),

                                FileUpload::make('receipt_image')
                                    ->label('Foto Bukti Resi Pengiriman')
                                    ->image()
                                    ->maxSize(10240)
                                    ->disk('public')
                                    ->directory('receipts')
                                    ->visibility('public')
                                    ->openable()
                                    ->downloadable()
                                    ->previewable(true)
                                    ->helperText('Upload foto bukti resi fisik pengiriman. Format: JPG, PNG, WEBP. Maksimal 10 MB.'),

                                Placeholder::make('payment_details')
                                    ->label('Info Gateway Midtrans')
                                    ->content(function ($record) {
                                        if (!$record || !$record->payment) {
                                            return new HtmlString('<div class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-sm font-medium text-amber-800 dark:border-amber-800/70 dark:bg-amber-950/50 dark:text-amber-300">Belum ada data transaksi Midtrans tercatat.</div>');
                                        }
                                        $p = $record->payment;
                                        $isPaid = in_array(strtolower($p->status ?? ''), ['settlement', 'capture', 'paid']);
                                        $statusLabel = e(strtoupper($p->status ?? 'PENDING'));
                                        $type = e(strtoupper($p->payment_type ?? 'ONLINE'));
                                        $trx = e($p->midtrans_transaction_id ?? '-');
                                        $gross = number_format($p->gross_amount ?? $record->total, 0, ',', '.');
                                        $bannerClasses = $isPaid
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800/70 dark:bg-emerald-950/50 dark:text-emerald-300'
                                            : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800/70 dark:bg-amber-950/50 dark:text-amber-300';

                                        return new HtmlString("
                                            <div class='flex flex-col gap-2.5 text-sm'>
                                                <div class='flex items-center justify-between rounded-xl border px-3.5 py-2.5 {$bannerClasses}'>
                                                    <span class='font-semibold'>Status Settlement</span>
                                                    <span class='rounded-full border border-current/25 bg-white px-3 py-0.5 text-xs font-bold uppercase dark:bg-gray-900'>{$statusLabel}</span>
                                                </div>
                                                <div class='grid grid-cols-2 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs dark:border-white/10 dark:bg-white/5'>
                                                    <div>
                                                        <span class='block text-slate-500 dark:text-gray-400'>Metode Bayar:</span>
                                                        <strong class='text-sm text-slate-900 dark:text-white'>{$type}</strong>
                                                    </div>
                                                    <div>
                                                        <span class='block text-slate-500 dark:text-gray-400'>Nominal Bayar:</span>
                                                        <strong class='text-sm text-blue-700 tabular-nums dark:text-blue-400'>Rp {$gross}</strong>
                                                    </div>
                                                    <div class='col-span-2 border-t border-slate-200 pt-2.5 dark:border-white/10'>
                                                        <span class='block text-slate-500 dark:text-gray-400'>ID Transaksi Midtrans:</span>
                                                        <code class='mt-1 inline-block rounded-md border border-slate-200 bg-white px-2.5 py-1 font-mono text-xs text-slate-700 dark:border-white/10 dark:bg-gray-900 dark:text-gray-200'>{$trx}</code>
                                                    </div>
                                                </div>
                                            </div>
                                        ");
                                    }),
                            ]),

                        // Right: Shipping and delivery info
                        Section::make('Tujuan & Penerima Pengiriman')
                            ->description('Data customer dan alamat kurir')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('shipping_name')
                                            ->label('Nama Penerima')
                                            ->required(),

                                        TextInput::make('shipping_phone')
                                            ->label('No. Telepon / WhatsApp')
                                            ->required(),
                                    ]),

                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('shipping_city')
                                            ->label('Kota / Kabupaten'),

                                        TextInput::make('shipping_postal_code')
                                            ->label('Kode Pos'),
                                    ]),

                                Textarea::make('shipping_address')
                                    ->label('Alamat Lengkap')
                                    ->rows(2)
                                    ->required(),

                                TextInput::make('notes')
                                    ->label('Catatan Pesanan')
                                    ->placeholder('Tidak ada catatan khusus dari pembeli'),
                            ]),
                    ]),
            ]);
    }
}
