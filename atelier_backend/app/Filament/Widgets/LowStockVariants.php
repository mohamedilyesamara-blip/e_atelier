<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Tables\ProductsTable;
use App\Models\ProductVariant;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStockVariants extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Stock à surveiller';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                ProductVariant::query()
                    ->with('product')
                    ->where('stock', '<=', ProductsTable::LOW_STOCK)
                    ->orderBy('stock')
            )
            ->description('Tailles et coloris épuisés ou presque. Cliquez sur une ligne pour mettre à jour le stock.')
            ->columns([
                TextColumn::make('product.title')->label('Article')->weight('bold')->searchable(),
                TextColumn::make('size')->label('Taille'),
                ColorColumn::make('color_code')->label(''),
                TextColumn::make('color')->label('Coloris'),
                TextColumn::make('stock')
                    ->label('Pièces restantes')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => $state === 0 ? 'Épuisé' : (string) $state)
                    ->color(fn (int $state): string => $state === 0 ? 'danger' : 'warning'),
            ])
            ->recordUrl(fn (ProductVariant $record): string => ProductResource::getUrl('edit', ['record' => $record->product_id]))
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle)
            ->emptyStateHeading('Stock correct partout');
    }
}
