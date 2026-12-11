<?php

namespace App\Filament\Resources\Banners\Schemas;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCollection;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;

class BannerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                FileUpload::make('image')
                    ->label('Image')
                    ->required()
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->disk('public')
                    ->directory('banners')
                    ->visibility('public')
                    ->maxSize(5120)
                    ->helperText('JPG, PNG ou WebP au format paysage, environ 1920 × 720 px, 5 Mo maximum. Sur téléphone, les côtés de l’image sont recadrés : gardez l’essentiel au centre.'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Titre (facultatif)')
                            ->placeholder('Ex. : Nouvelle collection')
                            ->helperText('Écrit en grand sur l’image. Laissez vide si le texte figure déjà sur la photo.')
                            ->maxLength(255)
                            ->live(onBlur: true),
                        TextInput::make('subtitle')
                            ->label('Sous-titre (facultatif)')
                            ->placeholder('Ex. : Jusqu’à -30 % sur les robes')
                            ->maxLength(255),
                    ]),
                TextInput::make('image_alt')
                    ->label('Texte écrit sur l’image')
                    ->placeholder('Ex. : Soldes d’été, jusqu’à -50 % sur les robes')
                    ->helperText('Recopiez le texte visible sur la photo : il est lu aux clientes malvoyantes. Obligatoire sans titre.')
                    ->required(fn (Get $get): bool => blank($get('title')))
                    ->maxLength(255),
                Grid::make(2)
                    ->schema([
                        Select::make('link_url')
                            ->label('Lien (facultatif)')
                            ->options(fn (?Banner $record): array => self::destinations($record?->link_url))
                            ->searchable()
                            ->placeholder('Aucun lien')
                            ->helperText('La page de la boutique qui s’ouvre quand la cliente clique sur la bannière.')
                            ->live(),
                        TextInput::make('link_label')
                            ->label('Texte du bouton (facultatif)')
                            ->placeholder('Découvrir')
                            ->helperText('Toute l’image reste cliquable, même sans bouton.')
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => filled($get('link_url'))),
                    ]),
                Grid::make(2)
                    ->schema([
                        DateTimePicker::make('starts_at')
                            ->label('Afficher à partir du (facultatif)')
                            ->native(false)
                            ->displayFormat('d/m/Y H:i')
                            ->seconds(false)
                            ->helperText('Laissé vide, la bannière est affichée tout de suite.'),
                        DateTimePicker::make('ends_at')
                            ->label('Retirer après le (facultatif)')
                            ->native(false)
                            ->displayFormat('d/m/Y H:i')
                            ->seconds(false)
                            ->after('starts_at')
                            ->validationMessages(['after' => 'La fin doit être après le début.'])
                            ->helperText('Pratique pour une promotion : la bannière disparaît toute seule.'),
                    ]),
                Toggle::make('is_active')
                    ->label('Active')
                    ->helperText('Désactivez-la pour la retirer du carrousel sans la supprimer.')
                    ->default(true),
            ]);
    }

    /**
     * The shop pages a banner can lead to, grouped like the shop menu. A link that is no
     * longer listed (deleted collection…) is kept, so the banner can still be saved.
     *
     * @return array<string, array<string, string>>
     */
    public static function destinations(?string $current = null): array
    {
        $destinations = array_filter([
            'Boutique' => [
                '/shop' => 'Toute la boutique',
                '/shop?promo=1' => 'Les promotions',
            ],
            'Collections' => ProductCollection::orderBy('position')
                ->get()
                ->mapWithKeys(fn (ProductCollection $collection): array => [
                    "/collections/{$collection->slug}" => $collection->title.($collection->is_active ? '' : ' (masquée)'),
                ])
                ->all(),
            'Catégories' => Category::orderBy('position')
                ->get()
                ->mapWithKeys(fn (Category $category): array => ["/shop?categorie={$category->slug}" => $category->name])
                ->all(),
            'Articles' => Product::orderBy('title')
                ->get(['id', 'title'])
                ->mapWithKeys(fn (Product $product): array => ["/product/{$product->id}" => $product->title])
                ->all(),
        ]);

        if (filled($current) && ! array_key_exists($current, Arr::collapse($destinations))) {
            $destinations['Lien actuel'] = [$current => $current];
        }

        return $destinations;
    }
}
