<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Support\ProductImages;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewInShop')
                ->label('Voir dans la boutique')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): string => rtrim((string) config('app.frontend_url'), '/').'/product/'.$this->getRecord()->getKey())
                ->openUrlInNewTab(),
            DeleteAction::make()
                ->label('Supprimer')
                ->modalHeading('Supprimer cet article ?')
                ->modalDescription('Il disparaîtra de la boutique. Les commandes déjà passées restent consultables.'),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['images'] = ProductImages::toDiskPaths($data['images'] ?? null);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['images'] = ProductImages::fromDiskPaths($data['images'] ?? null);

        return $data;
    }
}
