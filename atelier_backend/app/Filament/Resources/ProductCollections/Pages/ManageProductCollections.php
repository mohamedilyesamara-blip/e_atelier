<?php

namespace App\Filament\Resources\ProductCollections\Pages;

use App\Filament\Resources\ProductCollections\ProductCollectionResource;
use App\Models\ProductCollection;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageProductCollections extends ManageRecords
{
    protected static string $resource = ProductCollectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewHomePage')
                ->label('Voir la page d’accueil')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): string => rtrim((string) config('app.frontend_url'), '/').'/')
                ->openUrlInNewTab(),
            CreateAction::make()
                ->label('Nouvelle collection')
                ->icon(Heroicon::OutlinedPlus)
                ->createAnother(false)
                // New collections go to the end of the list.
                ->mutateDataUsing(fn (array $data): array => [
                    ...$data,
                    'position' => (int) ProductCollection::max('position') + 1,
                ]),
        ];
    }
}
