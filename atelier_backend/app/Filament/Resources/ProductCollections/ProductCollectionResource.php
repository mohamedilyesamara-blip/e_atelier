<?php

namespace App\Filament\Resources\ProductCollections;

use App\Filament\Resources\ProductCollections\Pages\ManageProductCollections;
use App\Filament\Resources\ProductCollections\Schemas\ProductCollectionForm;
use App\Filament\Resources\ProductCollections\Tables\ProductCollectionsTable;
use App\Models\ProductCollection;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ProductCollectionResource extends Resource
{
    protected static ?string $model = ProductCollection::class;

    protected static ?string $slug = 'collections';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Page d’accueil';

    protected static ?string $navigationLabel = 'Collections';

    protected static ?string $modelLabel = 'collection';

    protected static ?string $pluralModelLabel = 'collections';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return ProductCollectionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductCollectionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageProductCollections::route('/'),
        ];
    }
}
