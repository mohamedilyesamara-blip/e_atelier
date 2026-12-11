<?php

it('answers in French when the visitor sends no language', function () {
    $this->withHeader('Accept-Language', '')
        ->postJson('/api/orders', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['first_name' => 'Ce champ est requis.']);
});

it('answers in the language chosen on the site', function (string $language, string $message) {
    $this->postJson('/api/orders', [], ['Accept-Language' => $language])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['items' => $message]);
})->with([
    'English' => ['en', 'Your cart is empty.'],
    'Arabic' => ['ar', 'سلتك فارغة.'],
    'French' => ['fr-FR,fr;q=0.9', 'Votre panier est vide.'],
]);

it('falls back to French for a language the shop does not offer', function () {
    $this->postJson('/api/contact', [], ['Accept-Language' => 'de-DE'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name' => 'Ce champ est requis.']);
});
