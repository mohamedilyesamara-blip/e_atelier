<x-mail::message>
# Nouvelle commande {{ $order->reference }}

**Client :** {{ $order->customer_name }}<br>
**Téléphone :** {{ $order->phone }}<br>
@if ($order->email)
**Email :** {{ $order->email }}<br>
@endif
@include('mail.orders.address')
**Paiement :** à la livraison

@include('mail.orders.items')

@if ($order->note)
**Note du client :**

<x-mail::panel>
{!! nl2br(e($order->note)) !!}
</x-mail::panel>
@endif

Commande passée le {{ $order->created_at->format('d/m/Y à H:i') }}.
</x-mail::message>
