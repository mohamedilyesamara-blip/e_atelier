<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use Closure;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ProductForm
{
    private const SIZES = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '34', '36', '38', '40', '42', '44', '46', 'Taille unique'];

    private const COLORS = ['Noir', 'Blanc', 'Rouge', 'Bleu', 'Vert', 'Beige', 'Rose', 'Bordeaux', 'Marron', 'Gris'];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('L’article')
                    ->icon(Heroicon::OutlinedSwatch)
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Nom de l’article')
                            ->placeholder('Ex. : Robe longue en lin')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('category_id')
                            ->label('Catégorie')
                            ->relationship('category', 'name', fn ($query) => $query->orderBy('position'))
                            ->required()
                            ->preload()
                            ->searchable()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Nom de la nouvelle catégorie')
                                    ->required()
                                    ->maxLength(100),
                            ])
                            ->createOptionModalHeading('Nouvelle catégorie'),
                        TextInput::make('price')
                            ->label('Prix de vente')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->step(1)
                            ->suffix('DA')
                            ->live(onBlur: true),
                        Textarea::make('description')
                            ->label('Description')
                            ->helperText('Matière, coupe, conseils d’entretien… Ce texte est affiché sur la fiche de l’article.')
                            ->rows(5)
                            ->columnSpanFull(),
                    ]),

                Section::make('Photos')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->description('La première photo est celle affichée dans la boutique. Faites glisser les photos pour changer leur ordre.')
                    ->schema([
                        FileUpload::make('images')
                            ->hiddenLabel()
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->multiple()
                            ->reorderable()
                            ->appendFiles()
                            ->panelLayout('grid')
                            ->disk('public')
                            ->directory('products')
                            ->visibility('public')
                            ->maxFiles(Product::MAX_IMAGES)
                            ->maxSize(5120)
                            ->helperText('Jusqu’à '.Product::MAX_IMAGES.' photos JPG, PNG ou WebP, 5 Mo maximum chacune.'),
                    ]),

                Section::make('Mise en avant & promotion')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->description('Ce qui fait apparaître l’article sur la page d’accueil de la boutique.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_featured')
                            ->label('Coup de cœur')
                            ->helperText('L’article est présenté dans « Coups de cœur » sur la page d’accueil.')
                            ->live(),
                        TextInput::make('featured_position')
                            ->label('Ordre parmi les coups de cœur (facultatif)')
                            ->helperText('1 = affiché en premier. Laissé vide, l’article passe après ceux qui ont un numéro. Les 8 premiers coups de cœur sont affichés.')
                            ->integer()
                            ->minValue(1)
                            ->visible(fn (Get $get): bool => (bool) $get('is_featured')),
                        Grid::make(3)
                            ->columnSpanFull()
                            ->schema([
                                TextInput::make('sale_price')
                                    ->label('Prix promotionnel (facultatif)')
                                    ->numeric()
                                    ->minValue(1)
                                    ->step(1)
                                    ->suffix('DA')
                                    ->lt('price')
                                    ->validationMessages([
                                        'min' => 'Le prix promotionnel doit être supérieur à 0 DA. Laissez vide s’il n’y a pas de promotion.',
                                        'lt' => 'Le prix promotionnel doit être inférieur au prix de vente.',
                                    ])
                                    ->live(onBlur: true)
                                    ->helperText(fn (Get $get): string => self::discountHint($get('price'), $get('sale_price'))),
                                DateTimePicker::make('sale_starts_at')
                                    ->label('Début de la promotion (facultatif)')
                                    ->native(false)
                                    ->displayFormat('d/m/Y H:i')
                                    ->seconds(false)
                                    ->helperText('Laissé vide, la promotion commence tout de suite.'),
                                DateTimePicker::make('sale_ends_at')
                                    ->label('Fin de la promotion (facultatif)')
                                    ->native(false)
                                    ->displayFormat('d/m/Y H:i')
                                    ->seconds(false)
                                    ->after('sale_starts_at')
                                    ->validationMessages(['after' => 'La fin de la promotion doit être après son début.'])
                                    ->helperText('Le prix normal revient tout seul à cette date.'),
                            ]),
                        Select::make('collections')
                            ->label('Collections')
                            ->relationship('collections', 'title', fn ($query) => $query->orderBy('position'))
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->placeholder('Aucune collection')
                            ->helperText('L’article apparaît aussi dans ces collections. Elles se créent dans « Page d’accueil › Collections ».')
                            ->columnSpanFull(),
                    ]),

                Section::make('Tailles, coloris et stock')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->description('Une ligne par combinaison taille + coloris, avec le nombre de pièces disponibles.')
                    ->schema([
                        Repeater::make('variants')
                            ->hiddenLabel()
                            ->relationship()
                            ->table([
                                TableColumn::make('Taille')->markAsRequired(),
                                TableColumn::make('Coloris')->markAsRequired(),
                                TableColumn::make('Teinte'),
                                TableColumn::make('Pièces en stock')->markAsRequired(),
                            ])
                            ->schema([
                                TextInput::make('size')
                                    ->required()
                                    ->maxLength(20)
                                    ->datalist(self::SIZES),
                                TextInput::make('color')
                                    ->required()
                                    ->maxLength(50)
                                    ->datalist(self::COLORS),
                                ColorPicker::make('color_code')
                                    ->regex('/^#[0-9A-Fa-f]{6}$/'),
                                TextInput::make('stock')
                                    ->required()
                                    ->integer()
                                    ->minValue(0)
                                    ->default(0),
                            ])
                            ->defaultItems(1)
                            ->addActionLabel('Ajouter une taille ou un coloris')
                            ->reorderable(false)
                            ->rule(static fn (): Closure => self::uniqueSizeAndColor()),
                    ]),
            ]);
    }

    /**
     * Shows the discount as customers will see it ("-20 %") while the sale price is typed.
     */
    private static function discountHint(mixed $price, mixed $salePrice): string
    {
        if (is_numeric($price) && is_numeric($salePrice) && (float) $price > 0) {
            $discount = (new Product(['price' => $price, 'sale_price' => $salePrice]))->discount_percent;

            if ($discount !== null) {
                return "Soit -{$discount} %. Le prix de vente s’affiche barré à côté.";
            }
        }

        return 'Laissez vide s’il n’y a pas de promotion.';
    }

    /**
     * The same size + colour can only appear once per article.
     */
    private static function uniqueSizeAndColor(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $seen = [];

            foreach ((array) $value as $variant) {
                $key = mb_strtolower(trim((string) ($variant['size'] ?? ''))."\0".trim((string) ($variant['color'] ?? '')));

                if (isset($seen[$key])) {
                    $fail("La taille {$variant['size']} en {$variant['color']} apparaît deux fois.");

                    return;
                }

                $seen[$key] = true;
            }
        };
    }
}
