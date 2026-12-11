<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageCategories extends ManageRecords
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Nouvelle catégorie')
                ->icon(Heroicon::OutlinedPlus)
                ->createAnother(false)
                // New categories go to the end of the shop menu.
                ->mutateDataUsing(fn (array $data): array => [
                    ...$data,
                    'position' => (int) Category::max('position') + 1,
                ]),
        ];
    }
}
