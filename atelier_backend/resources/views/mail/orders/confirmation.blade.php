<x-mail::message>
# Merci pour votre commande, {{ $order->first_name }} !

Nous avons bien reçu votre commande **{{ $order->reference }}**. Nous vous appellerons au **{{ $order->phone }}** pour la confirmer avant l'expédition.

@include('mail.orders.items')

@include('mail.orders.address')
**Paiement :** en espèces à la livraison
@if ($order->delivery_price === null)

Les frais de livraison pour votre wilaya vous seront communiqués lors de l'appel de confirmation.
@endif

Pour toute question, répondez simplement à cet email.

À bientôt,<br>
{{ config('mail.from.name') }}
</x-mail::message>
