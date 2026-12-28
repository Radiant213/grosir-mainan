<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    public function mount(): void
    {
        parent::mount();

        $tab = request()->query('tab');
        if (is_string($tab) && array_key_exists($tab, $this->getCachedTabs())) {
            $this->activeTab = $tab;
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat Pesanan Manual'),
        ];
    }

    public function getTabs(): array
    {
        $awaitingCount = Order::where('status', 'awaiting_shipping_quote')->count();
        $toProcessCount = Order::whereIn('status', ['paid', 'processing'])->count();

        return [
            'all' => Tab::make('Semua'),

            'awaiting_quote' => Tab::make('Butuh Ongkir Kargo')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'awaiting_shipping_quote'))
                ->badge($awaitingCount > 0 ? (string) $awaitingCount : null)
                ->badgeColor('warning'),

            'to_process' => Tab::make('Siap Diproses')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['paid', 'processing']))
                ->badge($toProcessCount > 0 ? (string) $toProcessCount : null)
                ->badgeColor('primary'),

            'shipped' => Tab::make('Dikirim')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'shipped')),

            'delivered' => Tab::make('Selesai')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'delivered')),

            'cancelled' => Tab::make('Dibatalkan')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelled')),
        ];
    }
}
