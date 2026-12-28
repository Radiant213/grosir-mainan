<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use App\Services\ProductImportService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['category', 'primaryImage', 'images', 'priceTiers']))
            ->columns([
                ImageColumn::make('thumbnail_url')
                    ->label('Foto')
                    ->square()
                    ->imageSize(48)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover border border-slate-200'])
                    ->defaultImageUrl('https://images.unsplash.com/photo-1596461404969-9ae70f2830c1?auto=format&fit=crop&w=150&q=80'),

                TextColumn::make('name')
                    ->searchable(['name', 'sku'])
                    ->sortable()
                    ->weight('bold')
                    ->wrap()
                    ->description(function (Product $record): string {
                        $parts = [];
                        $parts[] = 'SKU: ' . ($record->sku ?: '-');
                        if ($record->category?->name) {
                            $parts[] = $record->category->name;
                        }
                        return implode(' • ', $parts);
                    })
                    ->label('Nama & SKU'),

                TextColumn::make('price')
                    ->sortable()
                    ->label('Harga')
                    ->formatStateUsing(function ($state, Product $record): string {
                        $tiers = $record->priceTiers->whereNull('variant_id');
                        if ($tiers->isNotEmpty()) {
                            $minTier = (float) $tiers->min('price');
                            return 'Mulai Rp ' . number_format($minTier, 0, ',', '.');
                        }
                        return 'Rp ' . number_format((float) $record->effective_price, 0, ',', '.');
                    })
                    ->description(function (Product $record): ?string {
                        $tiers = $record->priceTiers->whereNull('variant_id');
                        if ($tiers->isNotEmpty()) {
                            return 'Normal: Rp ' . number_format((float) $record->effective_price, 0, ',', '.') . ' (' . $tiers->count() . ' tier)';
                        }
                        return $record->sale_price ? 'Normal: Rp ' . number_format((float) $record->price, 0, ',', '.') : null;
                    })
                    ->weight('semibold'),

                TextColumn::make('stock')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->suffix(' pcs')
                    ->color(fn (int $state): string => match (true) {
                        $state <= 0 => 'danger',
                        $state <= 10 => 'warning',
                        default => 'success',
                    })
                    ->label('Stok'),

                TextColumn::make('is_sni')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'SNI' : 'Non-SNI')
                    ->label('SNI'),

                ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->onColor('success'),

                TextColumn::make('moq')
                    ->numeric()
                    ->suffix(' pcs')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('MOQ'),

                TextColumn::make('pcs_per_carton')
                    ->numeric()
                    ->placeholder('-')
                    ->suffix(' pcs/dus')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Isi/Karton'),

                TextColumn::make('age_range')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Usia'),

                ToggleColumn::make('is_featured')
                    ->label('Unggulan')
                    ->onColor('warning')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('total_sold')
                    ->numeric()
                    ->label('Terjual')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->relationship('category', 'name')
                    ->label('Kategori Mainan'),
                TernaryFilter::make('is_sni')
                    ->label('Sertifikasi SNI'),
                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
                TernaryFilter::make('is_featured')
                    ->label('Produk Unggulan'),
            ])
            ->headerActions([
                Action::make('download_template')
                    ->label('Template Excel (.xlsx)')
                    ->icon('heroicon-m-arrow-down-tray')
                    ->color('gray')
                    ->action(fn (ProductImportService $service) => $service->downloadTemplate()),

                Action::make('import_products')
                    ->label('Import Excel / CSV')
                    ->icon('heroicon-m-arrow-up-tray')
                    ->color('primary')
                    ->modalHeading('Import Data Produk (.xlsx / .csv)')
                    ->modalDescription('Unggah file Excel (.xlsx) atau CSV sesuai format template. Produk dengan SKU yang sama otomatis diperbarui.')
                    ->form([
                        FileUpload::make('file')
                            ->label('Pilih File Excel (.xlsx) atau CSV')
                            ->disk('local')
                            ->directory('temp-imports')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                'text/csv',
                                'text/plain',
                                'application/csv',
                                'text/comma-separated-values',
                            ])
                            ->required()
                            ->preserveFilenames(),
                    ])
                    ->action(function (array $data, ProductImportService $service) {
                        $filePath = storage_path('app/' . $data['file']);
                        $result = $service->importFromFile($filePath);
                        if (file_exists($filePath)) {
                            @unlink($filePath);
                        }

                        if ($result['success']) {
                            Notification::make()
                                ->title('Import Produk Selesai')
                                ->body("Berhasil mengimpor {$result['created']} produk baru dan memperbarui {$result['updated']} produk.")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Import Gagal')
                                ->body($result['message'] ?? 'Periksa format file Anda.')
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
