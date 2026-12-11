<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\Wilaya;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string|Htmlable
    {
        return "Coordonnées · {$this->getRecord()->reference}";
    }

    /**
     * Moving the order to another wilaya applies that wilaya's current delivery price.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Order $order */
        $order = $this->getRecord();
        $wilaya = isset($data['wilaya_id']) ? Wilaya::find($data['wilaya_id']) : null;

        if ($wilaya && $wilaya->id !== $order->wilaya_id) {
            $data['wilaya_name'] = $wilaya->label;
            $data['delivery_price'] = $wilaya->delivery_price;
            $data['total'] = round($order->subtotal + (float) $wilaya->delivery_price, 2);
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
