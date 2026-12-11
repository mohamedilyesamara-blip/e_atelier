<?php

namespace App\Filament\Resources\Testimonials\Tables;

use App\Filament\Resources\Testimonials\Schemas\TestimonialForm;
use App\Models\Testimonial;
use App\Support\HomePage;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class TestimonialsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->description('Les 9 premiers avis publiés sont affichés dans « Ils nous font confiance » sur la page d’accueil. Faites glisser les lignes (bouton « Réorganiser ») pour changer leur ordre.')
            ->reorderable('position')
            // Reordering saves all positions in one query, without model events.
            ->afterReordering(fn () => HomePage::forget())
            ->defaultSort('position')
            ->columns([
                ImageColumn::make('photo')
                    ->label('Photo')
                    ->disk('public')
                    ->imageHeight(48)
                    ->circular(),
                TextColumn::make('author_name')
                    ->label('Cliente')
                    ->weight('bold')
                    ->description(fn (Testimonial $record): ?string => $record->author_city)
                    ->searchable(['author_name', 'author_city']),
                TextColumn::make('rating')
                    ->label('Note')
                    ->formatStateUsing(fn (int $state): string => TestimonialForm::stars($state))
                    ->tooltip(fn (Testimonial $record): string => "{$record->rating} sur 5")
                    ->color('warning')
                    ->sortable(),
                TextColumn::make('content')
                    ->label('Avis')
                    ->limit(90)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('product.title')
                    ->label('Article')
                    ->placeholder('—')
                    ->toggleable(),
                ToggleColumn::make('is_published')
                    ->label('Publié')
                    ->alignCenter(),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier'),
                DeleteAction::make()
                    ->label('Supprimer')
                    ->modalHeading('Supprimer cet avis ?')
                    ->modalDescription('Il disparaîtra de la page d’accueil. Pour le retirer quelque temps seulement, décochez « Publié » plutôt.'),
            ])
            ->toolbarActions([])
            ->emptyStateIcon(Heroicon::OutlinedChatBubbleLeftRight)
            ->emptyStateHeading('Aucun avis')
            ->emptyStateDescription('Ajoutez les avis de vos clientes (message, appel, réseaux sociaux…) avec le bouton « Nouvel avis ».');
    }
}
