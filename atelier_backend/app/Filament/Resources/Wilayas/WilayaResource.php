<?php

namespace App\Filament\Resources\Wilayas;

use App\Filament\Resources\Wilayas\Pages\ManageWilayas;
use App\Filament\Resources\Wilayas\Tables\WilayasTable;
use App\Models\Wilaya;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Delivery prices per wilaya. The list of wilayas itself is fixed by law: it is
 * created by a migration and cannot be added to or deleted from the dashboard.
 */
class WilayaResource extends Resource
{
    protected static ?string $model = Wilaya::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $navigationLabel = 'Livraison';

    protected static ?string $modelLabel = 'wilaya';

    protected static ?string $pluralModelLabel = 'frais de livraison';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function table(Table $table): Table
    {
        return WilayasTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageWilayas::route('/'),
        ];
    }
}
