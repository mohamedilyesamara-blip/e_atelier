<?php

namespace App\Filament\Resources\Banners\Tables;

use App\Filament\Resources\Banners\Schemas\BannerForm;
use App\Models\Banner;
use App\Support\HomePage;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Arr;

class BannersTable
{
    public static function configure(Table $table): Table
    {
        // Shop pages by address, looked up once per page to show where each banner leads.
        $destinations = null;

        return $table
            ->description('Les bannières actives défilent en haut de la page d’accueil. Faites glisser les lignes (bouton « Réorganiser ») pour changer leur ordre.')
            ->reorderable('position')
            // Reordering saves all positions in one query, without model events.
            ->afterReordering(fn () => HomePage::forget())
            ->defaultSort('position')
            ->columns([
                ImageColumn::make('image')
                    ->label('Image')
                    ->disk('public')
                    ->imageHeight(64),
                TextColumn::make('title')
                    ->label('Bannière')
                    ->weight('bold')
                    ->placeholder('Sans titre')
                    ->description(fn (Banner $record): ?string => $record->subtitle)
                    ->searchable(['title', 'subtitle']),
                TextColumn::make('link_url')
                    ->label('Lien')
                    ->icon(Heroicon::OutlinedLink)
                    ->formatStateUsing(function (string $state) use (&$destinations): string {
                        $destinations ??= Arr::collapse(BannerForm::destinations());

                        return $destinations[$state] ?? $state;
                    })
                    ->placeholder('Aucun lien'),
                TextColumn::make('status')
                    ->label('Diffusion')
                    ->badge()
                    ->getStateUsing(fn (Banner $record): string => self::status($record))
                    ->formatStateUsing(fn (string $state, Banner $record): string => match ($state) {
                        'inactive' => 'Désactivée',
                        'scheduled' => 'À partir du '.$record->starts_at->format('d/m/Y H:i'),
                        'ended' => 'Terminée',
                        default => $record->ends_at ? 'En ligne jusqu’au '.$record->ends_at->format('d/m/Y H:i') : 'En ligne',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'live' => 'success',
                        'scheduled' => 'info',
                        default => 'gray',
                    }),
                ToggleColumn::make('is_active')
                    ->label('Active')
                    ->alignCenter(),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier'),
                DeleteAction::make()
                    ->label('Supprimer')
                    ->modalHeading('Supprimer cette bannière ?')
                    ->modalDescription('Elle disparaîtra du carrousel. Pour la retirer quelque temps seulement, désactivez-la plutôt.'),
            ])
            ->toolbarActions([])
            ->emptyStateIcon(Heroicon::OutlinedPhoto)
            ->emptyStateHeading('Aucune bannière')
            ->emptyStateDescription('Sans bannière, la page d’accueil commence directement par les articles. Ajoutez-en une avec le bouton « Nouvelle bannière ».');
    }

    /**
     * Whether the banner is shown right now, with the same rule as the homepage.
     */
    private static function status(Banner $banner): string
    {
        return match (true) {
            ! $banner->is_active => 'inactive',
            (bool) $banner->starts_at?->isFuture() => 'scheduled',
            (bool) $banner->ends_at?->isPast() => 'ended',
            default => 'live',
        };
    }
}
