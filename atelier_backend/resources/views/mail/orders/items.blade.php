<x-mail::table>
| Article | Taille / Couleur | Qté | Total |
|:--------|:-----------------|:---:|------:|
@foreach ($order->items as $item)
| {{ $item->title }} | {{ $item->size }} / {{ $item->color }} | {{ $item->quantity }} | {{ \App\Support\Money::format($item->line_total) }} |
@endforeach
| Livraison | {{ $order->wilaya_name }} | | {{ $order->delivery_price === null ? 'À confirmer' : \App\Support\Money::format($order->delivery_price) }} |
| **Total** | | | **{{ \App\Support\Money::format($order->total) }}** |
</x-mail::table>
