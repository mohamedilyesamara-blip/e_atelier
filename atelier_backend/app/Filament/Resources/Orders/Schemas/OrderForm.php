<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Wilaya;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Coordonnées de la cliente')
                    ->description('Pour corriger un numéro ou une adresse après l’appel de confirmation.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('first_name')
                            ->label('Prénom')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('last_name')
                            ->label('Nom')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('phone')
                            ->label('Téléphone')
                            ->tel()
                            ->required()
                            ->maxLength(20),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255),
                        Select::make('wilaya_id')
                            ->label('Wilaya')
                            ->options(fn (): array => Wilaya::orderBy('code')->get()->pluck('label', 'id')->all())
                            ->searchable()
                            ->helperText('Changer de wilaya applique son prix de livraison actuel au total.'),
                        TextInput::make('commune')
                            ->label('Commune')
                            ->maxLength(100),
                        Textarea::make('address')
                            ->label('Adresse ou lien de localisation')
                            ->rows(3)
                            ->maxLength(500)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
