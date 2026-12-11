<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\OrderStatusActions;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string|Htmlable
    {
        return "Commande {$this->getRecord()->reference}";
    }

    protected function getHeaderActions(): array
    {
        return [
            OrderStatusActions::call(),
            ...OrderStatusActions::all(),
            EditAction::make()
                ->label('Corriger les coordonnées')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray'),
        ];
    }
}
