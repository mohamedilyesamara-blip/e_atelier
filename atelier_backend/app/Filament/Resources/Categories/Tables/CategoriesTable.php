<?php

namespace App\Filament\Resources\Categories\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->description('Faites glisser les lignes (bouton « Réorganiser ») pour changer l’ordre des catégories dans la boutique.')
            ->reorderable('position')
            ->defaultSort('position')
            ->columns([
                TextColumn::make('name')
                    ->label('Catégorie')
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('products_count')
                    ->label('Articles')
                    ->counts('products')
                    ->badge()
                    ->color('gray')
                    ->alignCenter(),
                TextColumn::make('description')
                    ->label('Description')
                    ->limit(80)
                    ->placeholder('—')
                    ->wrap(),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier'),
                DeleteAction::make()
                    ->label('Supprimer')
                    ->modalHeading('Supprimer cette catégorie ?')
                    ->modalDescription('Les articles de cette catégorie ne sont pas supprimés : ils apparaîtront dans « Autres » jusqu’à ce que vous leur choisissiez une nouvelle catégorie.'),
            ])
            ->toolbarActions([])
            ->emptyStateIcon(Heroicon::OutlinedTag)
            ->emptyStateHeading('Aucune catégorie');
    }
}
