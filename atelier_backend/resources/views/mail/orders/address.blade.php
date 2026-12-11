**Wilaya :** {{ $order->wilaya_name ?? '—' }}<br>
**Commune :** {{ $order->commune ?? '—' }}<br>
@if ($order->address_is_link)
**Localisation :** <a href="{{ $order->address }}">ouvrir la carte</a><br>
@elseif ($order->address)
**Adresse :** {{ $order->address }}<br>
@endif
