<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('export_catalog_pdf')
                    ->label('Katalog PDF (Siap Cetak / WA)')
                    ->icon('heroicon-m-document-text')
                    ->color('primary')
                    ->url(url('/api/catalog/export?format=pdf'))
                    ->openUrlInNewTab(),

                Action::make('export_catalog_xlsx')
                    ->label('Katalog Excel (.xlsx)')
                    ->icon('heroicon-m-table-cells')
                    ->color('success')
                    ->url(url('/api/catalog/export?format=xlsx'))
                    ->openUrlInNewTab(),
            ])
                ->label('Download Katalog Grosir')
                ->icon('heroicon-m-arrow-down-tray')
                ->color('gray')
                ->button(),

            CreateAction::make()->label('Tambah Mainan'),
        ];
    }
}
