<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderStatusActions;
use App\Support\Money;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')
                    ->label('N° de commande')
                    ->weight('bold')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Numéro copié'),
                TextColumn::make('created_at')
                    ->label('Reçue')
                    ->since()
                    ->dateTimeTooltip('d/m/Y à H:i')
                    ->sortable(),
                TextColumn::make('customer_name')
                    ->label('Cliente')
                    ->searchable(['first_name', 'last_name']),
                TextColumn::make('phone')
                    ->label('Téléphone')
                    ->icon(Heroicon::OutlinedPhone)
                    ->searchable()
                    ->url(fn ($record): string => 'tel:'.$record->phone),
                TextColumn::make('wilaya_name')
                    ->label('Wilaya')
                    ->description(fn ($record): ?string => $record->commune)
                    ->placeholder('—')
                    ->searchable(['wilaya_name', 'commune']),
                TextColumn::make('items_sum_quantity')
                    ->label('Pièces')
                    ->sum('items', 'quantity')
                    ->alignCenter(),
                TextColumn::make('total')
                    ->label('Montant')
                    ->formatStateUsing(fn ($state): string => Money::format($state))
                    ->sortable()
                    ->alignEnd(),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options(OrderStatus::class),
                Filter::make('today')
                    ->label('Reçues aujourd’hui')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereDate('created_at', today())),
            ])
            ->recordActions([
                ViewAction::make()->label('Ouvrir'),
                ActionGroup::make([
                    OrderStatusActions::call(),
                    ...OrderStatusActions::all(),
                ])->label('Actions')->button()->color('gray'),
            ])
            ->toolbarActions([])
            ->poll('30s')
            ->emptyStateIcon(Heroicon::OutlinedShoppingBag)
            ->emptyStateHeading('Aucune commande ici')
            ->emptyStateDescription('Les nouvelles commandes passées sur le site apparaîtront automatiquement.');
    }
}
