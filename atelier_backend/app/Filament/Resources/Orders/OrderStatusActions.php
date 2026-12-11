<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * One button per step of an order's life, shown only when that step is possible.
 */
class OrderStatusActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [
            self::make(
                'confirm',
                OrderStatus::Confirmed,
                label: 'Confirmer',
                heading: 'Confirmer la commande ?',
                description: 'À faire après avoir appelé la cliente pour valider les articles et l’adresse de livraison.',
            ),
            self::make(
                'ship',
                OrderStatus::Shipped,
                label: 'Marquer expédiée',
                heading: 'La commande est partie ?',
                description: 'Le colis a été remis au livreur.',
            ),
            self::make(
                'deliver',
                OrderStatus::Delivered,
                label: 'Marquer livrée et payée',
                heading: 'La commande a été livrée ?',
                description: 'La cliente a reçu son colis et a payé à la livraison.',
            ),
            self::make(
                'cancel',
                OrderStatus::Cancelled,
                label: 'Annuler',
                heading: 'Annuler la commande ?',
                description: 'Les articles seront remis en stock. Une commande annulée ne peut pas être réactivée.',
                submitLabel: 'Oui, annuler la commande',
            ),
        ];
    }

    public static function call(): Action
    {
        return Action::make('call')
            ->label('Appeler')
            ->icon(Heroicon::OutlinedPhone)
            ->color('gray')
            ->url(fn (Order $record): string => 'tel:'.$record->phone);
    }

    private static function make(
        string $name,
        OrderStatus $status,
        string $label,
        string $heading,
        string $description,
        ?string $submitLabel = null,
    ): Action {
        return Action::make($name)
            ->label($label)
            ->icon($status->getIcon())
            ->color($status->getColor())
            ->visible(fn (Order $record): bool => $record->status->canMoveTo($status))
            ->requiresConfirmation()
            ->modalHeading($heading)
            ->modalDescription($description)
            ->modalSubmitActionLabel($submitLabel ?? 'Oui, '.mb_strtolower($label))
            ->modalCancelActionLabel('Retour')
            ->action(function (Order $record) use ($status): void {
                $record->transitionTo($status);

                Notification::make()
                    ->title("Commande {$record->reference} : {$status->getLabel()}")
                    ->success()
                    ->send();
            });
    }
}
