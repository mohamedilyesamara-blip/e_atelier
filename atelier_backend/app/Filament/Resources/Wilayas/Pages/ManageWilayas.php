<?php

namespace App\Filament\Resources\Wilayas\Pages;

use App\Filament\Resources\Wilayas\WilayaResource;
use Filament\Resources\Pages\ManageRecords;

class ManageWilayas extends ManageRecords
{
    protected static string $resource = WilayaResource::class;

    protected ?string $heading = 'Frais de livraison par wilaya';
}
