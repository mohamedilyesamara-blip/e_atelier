<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrders extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Commandes à traiter';

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->where('status', OrderStatus::Processing)->oldest())
            ->description('Les plus anciennes en premier : appelez la cliente puis confirmez la commande.')
            ->columns([
                TextColumn::make('created_at')->label('Reçue')->since()->dateTimeTooltip('d/m/Y à H:i'),
                TextColumn::make('reference')->label('N° de commande')->weight('bold'),
                TextColumn::make('customer_name')->label('Cliente'),
                TextColumn::make('phone')
                    ->label('Téléphone')
                    ->icon(Heroicon::OutlinedPhone)
                    ->url(fn (Order $record): string => 'tel:'.$record->phone),
                TextColumn::make('total')->label('Montant')->formatStateUsing(fn ($state): string => Money::format($state)),
            ])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                Action::make('open')
                    ->label('Traiter')
                    ->icon(Heroicon::OutlinedArrowRight)
                    ->button()
                    ->url(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record])),
            ])
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->poll('30s')
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle)
            ->emptyStateHeading('Aucune commande en attente')
            ->emptyStateDescription('Les nouvelles commandes apparaîtront ici automatiquement.');
    }
}
