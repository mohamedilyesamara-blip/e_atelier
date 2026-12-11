<?php

namespace App\Filament\Resources\ProductCollections\Tables;

use App\Models\ProductCollection;
use App\Support\HomePage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ProductCollectionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->description('Une collection regroupe des articles autour d’un thème. Faites glisser les lignes (bouton « Réorganiser ») pour choisir celles présentées en premier sur la page d’accueil.')
            ->reorderable('position')
            // Reordering saves all positions in one query, without model events.
            ->afterReordering(fn () => HomePage::forget())
            ->defaultSort('position')
            ->columns([
                ImageColumn::make('image')
                    ->label('Photo')
                    ->disk('public')
                    ->imageHeight(64)
                    ->square(),
                TextColumn::make('title')
                    ->label('Collection')
                    ->weight('bold')
                    ->description(fn (ProductCollection $record): ?string => $record->description ? Str::limit($record->description, 80) : null)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('products_count')
                    ->label('Articles')
                    ->counts('products')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'gray' : 'warning')
                    ->alignCenter(),
                ToggleColumn::make('is_active')
                    ->label('Visible')
                    ->tooltip('Visible dans la boutique')
                    ->alignCenter(),
                ToggleColumn::make('show_on_home')
                    ->label('Sur l’accueil')
                    ->tooltip('Présentée sur la page d’accueil')
                    ->alignCenter(),
            ])
            ->recordActions([
                Action::make('viewInShop')
                    ->label('Voir')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (ProductCollection $record): string => rtrim((string) config('app.frontend_url'), '/').'/collections/'.$record->slug)
                    ->openUrlInNewTab()
                    ->visible(fn (ProductCollection $record): bool => $record->is_active),
                EditAction::make()->label('Modifier'),
                DeleteAction::make()
                    ->label('Supprimer')
                    ->modalHeading('Supprimer cette collection ?')
                    ->modalDescription('Les articles ne sont pas supprimés, ils sont seulement retirés de la collection. Pensez aux bannières qui mènent à sa page.'),
            ])
            ->toolbarActions([])
            ->emptyStateIcon(Heroicon::OutlinedRectangleGroup)
            ->emptyStateHeading('Aucune collection')
            ->emptyStateDescription('Créez une collection (« Fêtes et mariages », « Été 2026 »…) pour mettre un thème en avant sur la page d’accueil.');
    }
}
