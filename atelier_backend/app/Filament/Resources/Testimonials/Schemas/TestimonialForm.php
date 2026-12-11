<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;

class TestimonialForm
{
    private const RATINGS = [
        5 => 'Excellent',
        4 => 'Très bien',
        3 => 'Bien',
        2 => 'Moyen',
        1 => 'Décevant',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(2)
                    ->schema([
                        TextInput::make('author_name')
                            ->label('Prénom de la cliente')
                            ->placeholder('Ex. : Amina B.')
                            ->helperText('Affiché sous l’avis. Le prénom et l’initiale du nom suffisent.')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('author_city')
                            ->label('Ville (facultatif)')
                            ->placeholder('Ex. : Oran')
                            ->maxLength(100),
                    ]),
                Textarea::make('content')
                    ->label('Avis')
                    ->helperText('Recopiez l’avis tel que la cliente l’a donné. Quelques phrases se lisent mieux sur téléphone.')
                    ->required()
                    ->rows(4)
                    ->maxLength(1000),
                Grid::make(2)
                    ->schema([
                        Select::make('rating')
                            ->label('Note')
                            ->options(collect(self::RATINGS)->map(fn (string $label, int $rating): string => self::stars($rating).'  '.$label)->all())
                            ->default(5)
                            ->required()
                            ->selectablePlaceholder(false),
                        Select::make('product_id')
                            ->label('Article acheté (facultatif)')
                            ->relationship('product', 'title', fn ($query) => $query->orderBy('title'))
                            ->preload()
                            ->searchable()
                            ->placeholder('Aucun article')
                            ->helperText('Un lien vers l’article est affiché sous l’avis.'),
                    ]),
                FileUpload::make('photo')
                    ->label('Photo de la cliente (facultatif)')
                    ->avatar()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->disk('public')
                    ->directory('testimonials')
                    ->visibility('public')
                    ->maxSize(5120)
                    ->helperText('Seulement avec son accord (JPG, PNG ou WebP). Sans photo, ses initiales sont affichées.'),
                Toggle::make('is_published')
                    ->label('Publié sur le site')
                    ->helperText('Décochez pour retirer l’avis du site sans le supprimer.')
                    ->default(true),
            ]);
    }

    /**
     * "★★★★☆" for a rating of 4 out of 5.
     */
    public static function stars(int $rating): string
    {
        return str_repeat('★', $rating).str_repeat('☆', 5 - $rating);
    }
}
