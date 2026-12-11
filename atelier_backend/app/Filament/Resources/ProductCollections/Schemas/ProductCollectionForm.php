<?php

namespace App\Filament\Resources\ProductCollections\Schemas;

use App\Models\Product;
use App\Models\ProductCollection;
use App\Support\Money;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductCollectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('title')
                    ->label('Nom de la collection')
                    ->placeholder('Ex. : Automne-Hiver 2026')
                    ->helperText('Affiché sur la page d’accueil et en haut de la page de la collection.')
                    ->required()
                    ->maxLength(255)
                    ->rule(static fn (?ProductCollection $record): Closure => self::uniqueAddress($record)),
                Textarea::make('description')
                    ->label('Description (facultatif)')
                    ->helperText('Une ou deux phrases pour donner envie de découvrir la collection.')
                    ->rows(3),
                FileUpload::make('image')
                    ->label('Photo (facultatif)')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->disk('public')
                    ->directory('collections')
                    ->visibility('public')
                    ->maxSize(5120)
                    ->helperText('Photo d’ambiance (JPG, PNG ou WebP) présentée sur la page d’accueil et en haut de la collection, 5 Mo maximum.'),
                Select::make('products')
                    ->label('Articles de la collection')
                    ->relationship('products', 'title', fn ($query) => $query->orderBy('title'))
                    ->getOptionLabelFromRecordUsing(fn (Product $record): string => $record->title.' · '.Money::format($record->price))
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->placeholder('Choisissez des articles')
                    ->helperText('Tapez le nom d’un article pour le retrouver. Un article peut faire partie de plusieurs collections.'),
                Grid::make(2)
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Visible dans la boutique')
                            ->helperText('Désactivée, sa page n’est plus accessible. Les articles restent en vente.')
                            ->default(true),
                        Toggle::make('show_on_home')
                            ->label('Présentée sur la page d’accueil')
                            ->helperText('Les 4 premières collections visibles de la liste sont présentées.')
                            ->default(true),
                    ]),
            ]);
    }

    /**
     * The page address is made from the name ("Été 2026" → /collections/ete-2026), so two
     * collections cannot have names that give the same address, and a name of symbols only
     * ("★★★") gives none.
     */
    private static function uniqueAddress(?ProductCollection $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            $slug = Str::slug((string) $value);

            if ($slug === '') {
                $fail('Le nom doit contenir au moins une lettre ou un chiffre.');

                return;
            }

            $owner = ProductCollection::where('slug', $slug)
                ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                ->first();

            if ($owner) {
                $fail("L’adresse /collections/{$slug} est déjà utilisée par « {$owner->title} ».");
            }
        };
    }
}
