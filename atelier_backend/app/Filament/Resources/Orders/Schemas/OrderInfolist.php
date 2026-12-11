<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use App\Support\Money;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Articles commandés')
                    ->icon(Heroicon::OutlinedShoppingBag)
                    ->columnSpan(2)
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Article'),
                                TableColumn::make('Taille'),
                                TableColumn::make('Coloris'),
                                TableColumn::make('Quantité'),
                                TableColumn::make('Prix unitaire'),
                                TableColumn::make('Total'),
                            ])
                            ->schema([
                                TextEntry::make('title')->weight('bold'),
                                TextEntry::make('size'),
                                TextEntry::make('color'),
                                TextEntry::make('quantity'),
                                TextEntry::make('unit_price')
                                    ->formatStateUsing(fn ($state): string => Money::format($state)),
                                TextEntry::make('line_total')
                                    ->formatStateUsing(fn ($state): string => Money::format($state)),
                            ]),
                        TextEntry::make('subtotal')
                            ->label('Articles')
                            ->formatStateUsing(fn ($state): string => Money::format($state))
                            ->inlineLabel(),
                        TextEntry::make('delivery_price')
                            ->label('Livraison')
                            ->formatStateUsing(fn ($state): string => Money::format($state))
                            ->placeholder('À annoncer par téléphone (prix non fixé pour cette wilaya)')
                            ->inlineLabel(),
                        TextEntry::make('total')
                            ->label('Total à encaisser à la livraison')
                            ->formatStateUsing(fn ($state): string => Money::format($state))
                            ->size(TextSize::Large)
                            ->weight('bold')
                            ->color('primary'),
                    ]),

                Section::make('Cliente')
                    ->icon(Heroicon::OutlinedUser)
                    ->columnSpan(1)
                    ->schema([
                        TextEntry::make('customer_name')
                            ->label('Nom')
                            ->weight('bold'),
                        TextEntry::make('phone')
                            ->label('Téléphone')
                            ->icon(Heroicon::OutlinedPhone)
                            ->url(fn (Order $record): string => 'tel:'.$record->phone)
                            ->copyable()
                            ->copyMessage('Numéro copié'),
                        TextEntry::make('email')
                            ->label('Email')
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->placeholder('Non renseigné')
                            ->url(fn (Order $record): ?string => $record->email ? 'mailto:'.$record->email : null),
                        TextEntry::make('wilaya_name')
                            ->label('Wilaya')
                            ->icon(Heroicon::OutlinedMap)
                            ->placeholder('Non renseignée'),
                        TextEntry::make('commune')
                            ->label('Commune')
                            ->placeholder('Non renseignée'),
                        TextEntry::make('address')
                            ->label(fn (Order $record): string => $record->address_is_link ? 'Localisation' : 'Adresse de livraison')
                            ->icon(Heroicon::OutlinedMapPin)
                            ->formatStateUsing(fn (Order $record, string $state): string => $record->address_is_link ? 'Ouvrir la localisation' : $state)
                            ->url(fn (Order $record): ?string => $record->address_is_link ? $record->address : null)
                            ->openUrlInNewTab()
                            ->color(fn (Order $record): ?string => $record->address_is_link ? 'primary' : null)
                            ->placeholder('Non renseignée'),
                        TextEntry::make('note')
                            ->label('Message de la cliente')
                            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                            ->placeholder('Aucun message')
                            ->color(fn (Order $record): ?string => $record->note ? 'warning' : null)
                            ->weight(fn (Order $record): ?string => $record->note ? 'bold' : null),
                    ]),

                Section::make('Suivi')
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->columnSpan(1)
                    ->columnStart(3)
                    ->schema([
                        TextEntry::make('status')
                            ->label('Statut')
                            ->badge(),
                        TextEntry::make('reference')
                            ->label('N° de commande')
                            ->copyable(),
                        TextEntry::make('created_at')
                            ->label('Reçue le')
                            ->dateTime('d/m/Y à H:i'),
                        TextEntry::make('payment_method')
                            ->label('Paiement')
                            ->formatStateUsing(fn (): string => 'En espèces, à la livraison'),
                    ]),
            ]);
    }
}
