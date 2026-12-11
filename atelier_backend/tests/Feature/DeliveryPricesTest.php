<?php

use App\Models\Wilaya;

it('starts every wilaya with a default delivery price', function () {
    $prices = Wilaya::pluck('delivery_price', 'name')->map(fn ($price) => (int) $price);

    expect($prices)->toHaveCount(69)
        ->and($prices['Alger'])->toBe(400)
        ->and($prices->only(['Béchar', 'El Bayadh', 'Djelfa', 'Ouargla', 'Naâma', 'Biskra', 'Ghardaïa', 'Laghouat', 'El Oued'])->unique()->values()->all())->toBe([850])
        ->and($prices->only(['Timimoun', 'In Salah', 'Illizi', 'Tamanrasset', 'Adrar'])->unique()->values()->all())->toBe([1200])
        ->and($prices->filter(fn (int $price) => $price === 700))->toHaveCount(54)
        ->and($prices['Oran'])->toBe(700);
});
