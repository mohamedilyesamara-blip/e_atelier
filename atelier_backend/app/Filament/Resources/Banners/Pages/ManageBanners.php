<?php

namespace App\Filament\Resources\Banners\Pages;

use App\Filament\Resources\Banners\BannerResource;
use App\Models\Banner;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageBanners extends ManageRecords
{
    protected static string $resource = BannerResource::class;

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
                ->label('Nouvelle bannière')
                ->icon(Heroicon::OutlinedPlus)
                ->createAnother(false)
                // New banners go to the end of the carousel.
                ->mutateDataUsing(fn (array $data): array => [
                    ...$data,
                    'position' => (int) Banner::max('position') + 1,
                ]),
        ];
    }
}
