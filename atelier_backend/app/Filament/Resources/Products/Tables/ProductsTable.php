<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use App\Support\Money;
use App\Support\ProductImages;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public const LOW_STOCK = 5;

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo')
                    ->label('Photo')
                    ->disk('public')
                    ->getStateUsing(fn (Product $record): ?string => ProductImages::firstDiskPath($record->images))
                    ->imageHeight(64)
                    ->square(),
                TextColumn::make('title')
                    ->label('Article')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label('Catégorie')
                    ->badge()
                    ->color('gray')
                    ->placeholder('Sans catégorie')
                    ->sortable(),
                TextColumn::make('price')
                    ->label('Prix')
                    // During a promotion, the price customers pay, with the discount underneath.
                    ->formatStateUsing(fn (Product $record): string => Money::format($record->current_price))
                    ->description(fn (Product $record): ?string => self::promotion($record))
                    ->color(fn (Product $record): ?string => $record->is_on_sale ? 'danger' : null)
                    // Sorted on the displayed price, not the regular one.
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderByCurrentPrice($direction))
                    ->alignEnd(),
                ToggleColumn::make('is_featured')
                    ->label('Coup de cœur')
                    ->tooltip('Présenté dans « Coups de cœur » sur la page d’accueil')
                    ->onIcon(Heroicon::Heart)
                    ->alignCenter(),
                TextColumn::make('variants_sum_stock')
                    ->label('En stock')
                    ->sum('variants', 'stock')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => (int) $state > 0 ? "{$state} pièces" : 'Épuisé')
                    ->color(fn ($state): string => match (true) {
                        (int) $state === 0 => 'danger',
                        (int) $state <= self::LOW_STOCK => 'warning',
                        default => 'success',
                    })
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('variants_count')
                    ->label('Tailles / coloris')
                    ->counts('variants')
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Modifié')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('category')
                    ->label('Catégorie')
                    ->relationship('category', 'name')
                    ->preload(),
                Filter::make('sold_out_variant')
                    ->label('Une taille ou un coloris est épuisé')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereHas('variants', fn (Builder $q) => $q->where('stock', 0))),
                Filter::make('low_stock')
                    ->label('Stock faible')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereHas(
                        'variants',
                        fn (Builder $q) => $q->whereBetween('stock', [1, self::LOW_STOCK])
                    )),
                Filter::make('featured')
                    ->label('Coup de cœur')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('is_featured', true)),
                Filter::make('on_sale')
                    ->label('En promotion')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->onSale()),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier'),
                DeleteAction::make()
                    ->label('Supprimer')
                    ->modalHeading('Supprimer cet article ?')
                    ->modalDescription('Il disparaîtra de la boutique. Les commandes déjà passées restent consultables.'),
            ])
            ->toolbarActions([])
            ->emptyStateIcon(Heroicon::OutlinedSwatch)
            ->emptyStateHeading('Aucun article')
            ->emptyStateDescription('Ajoutez votre premier article avec le bouton « Nouvel article ».');
    }

    /**
     * "-20 % · au lieu de 10 000 DA" during a promotion, or the day a planned one starts.
     */
    private static function promotion(Product $record): ?string
    {
        if ($record->is_on_sale) {
            return "-{$record->discount_percent} % · au lieu de ".Money::format($record->price);
        }

        if ($record->sale_price !== null
            && (float) $record->sale_price < (float) $record->price
            && $record->sale_starts_at?->isFuture()) {
            return 'Promotion prévue le '.$record->sale_starts_at->format('d/m/Y');
        }

        return null;
    }
}
