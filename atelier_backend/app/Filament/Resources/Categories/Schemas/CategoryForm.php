<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('name')
                    ->label('Nom')
                    ->placeholder('Ex. : Robes de soirée')
                    ->helperText('Tel qu’il apparaît dans le menu de la boutique.')
                    ->required()
                    ->maxLength(100)
                    ->unique(ignoreRecord: true),
                Textarea::make('description')
                    ->label('Description (facultatif)')
                    ->helperText('Courte phrase affichée en haut de la catégorie dans la boutique.')
                    ->rows(3),
            ]);
    }
}
