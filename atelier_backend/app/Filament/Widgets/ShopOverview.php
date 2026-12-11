<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Support\Money;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ShopOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $toProcess = Order::where('status', OrderStatus::Processing)->count();

        $monthOrders = Order::query()
            ->where('created_at', '>=', now()->startOfMonth())
            ->where('status', '!=', OrderStatus::Cancelled);

        $soldOut = ProductVariant::where('stock', 0)->count();

        return [
            Stat::make('Commandes à traiter', $toProcess)
                ->description($toProcess > 0 ? 'Cliquez pour les voir' : 'Tout est à jour')
                ->descriptionIcon($toProcess > 0 ? Heroicon::OutlinedPhone : Heroicon::OutlinedCheckCircle)
                ->color($toProcess > 0 ? 'warning' : 'success')
                ->url(OrderResource::getUrl('index')),
            // Delivery fees are passed on to the courier: they are not sales.
            Stat::make('Ventes du mois', Money::format((clone $monthOrders)->sum('total') - (clone $monthOrders)->sum('delivery_price')))
                ->description((clone $monthOrders)->count().' commandes depuis le 1er')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('primary'),
            Stat::make('Tailles / coloris épuisés', $soldOut)
                ->description($soldOut > 0 ? 'À réassortir' : 'Aucune rupture')
                ->descriptionIcon(Heroicon::OutlinedArchiveBox)
                ->color($soldOut > 0 ? 'danger' : 'success')
                ->url(ProductResource::getUrl('index', ['filters' => ['sold_out_variant' => ['isActive' => true]]])),
        ];
    }
}
