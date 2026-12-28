<?php

namespace App\Filament\Resources\Settings\Pages;

use App\Filament\Pages\WholesaleSettings;
use App\Filament\Resources\Settings\SettingResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSettings extends ListRecords
{
    protected static string $resource = SettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('wholesale_settings')
                ->label('Mode Pengaturan Cepat (Grosir & Ongkir)')
                ->icon('heroicon-m-adjustments-horizontal')
                ->color('primary')
                ->url(fn () => WholesaleSettings::getUrl()),
            CreateAction::make(),
        ];
    }
}
