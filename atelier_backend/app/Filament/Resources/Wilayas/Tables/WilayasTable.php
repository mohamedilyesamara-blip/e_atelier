<?php

namespace App\Filament\Resources\Wilayas\Tables;

use App\Models\Wilaya;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class WilayasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->description('Le prix saisi est ajouté au total de la commande et affiché à la cliente quand elle choisit sa wilaya. Laissez vide pour annoncer « frais communiqués par téléphone ». Décochez « Livrée » pour ne plus proposer une wilaya.')
            ->defaultSort('code')
            ->paginated([25, 50, 'all'])
            ->defaultPaginationPageOption('all')
            ->columns([
                TextColumn::make('code')
                    ->label('N°')
                    ->formatStateUsing(fn (int $state): string => str_pad((string) $state, 2, '0', STR_PAD_LEFT))
                    ->sortable()
                    ->searchable()
                    ->width('1%'),
                TextColumn::make('name')
                    ->label('Wilaya')
                    ->weight('bold')
                    ->sortable()
                    ->searchable(),
                TextInputColumn::make('delivery_price')
                    ->label('Prix de livraison')
                    ->type('number')
                    ->step(10)
                    ->suffix('DA')
                    ->extraInputAttributes(['placeholder' => 'Non fixé', 'min' => 0])
                    ->rules(['nullable', 'numeric', 'min:0', 'max:100000'])
                    ->sortable(),
                ToggleColumn::make('delivers')
                    ->label('Livrée')
                    ->alignCenter(),
            ])
            ->filters([
                TernaryFilter::make('price_set')
                    ->label('Prix de livraison')
                    ->placeholder('Toutes')
                    ->trueLabel('Prix fixé')
                    ->falseLabel('Prix non fixé')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('delivery_price'),
                        false: fn (Builder $query): Builder => $query->whereNull('delivery_price'),
                    ),
                TernaryFilter::make('delivers')
                    ->label('Livraison')
                    ->placeholder('Toutes')
                    ->trueLabel('Livrées')
                    ->falseLabel('Non livrées'),
            ])
            ->recordActions([])
            ->toolbarActions([
                BulkAction::make('setDeliveryPrice')
                    ->label('Fixer le prix pour la sélection')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->modalHeading('Prix de livraison des wilayas sélectionnées')
                    ->modalSubmitActionLabel('Appliquer')
                    ->schema([
                        TextInput::make('delivery_price')
                            ->label('Prix de livraison')
                            ->helperText('Laissez vide pour « frais communiqués par téléphone ».')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100000)
                            ->suffix('DA'),
                    ])
                    ->action(function (Collection $records, array $data): void {
                        $price = filled($data['delivery_price']) ? $data['delivery_price'] : null;
                        $records->each(fn (Wilaya $wilaya) => $wilaya->update(['delivery_price' => $price]));

                        Notification::make()
                            ->title($records->count().' wilaya(s) mise(s) à jour')
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
                BulkAction::make('toggleDelivery')
                    ->label('Activer / désactiver la livraison')
                    ->icon(Heroicon::OutlinedTruck)
                    ->color('gray')
                    ->modalHeading('Livraison des wilayas sélectionnées')
                    ->schema([
                        Toggle::make('delivers')
                            ->label('Livrer dans ces wilayas')
                            ->default(true),
                    ])
                    ->action(fn (Collection $records, array $data) => $records->each(
                        fn (Wilaya $wilaya) => $wilaya->update(['delivers' => $data['delivers']])
                    ))
                    ->deselectRecordsAfterCompletion(),
            ]);
    }
}
