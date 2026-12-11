<?php

namespace App\Http\Controllers;

use App\Mail\NewOrderReceived;
use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Wilaya;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderController extends Controller
{
    /**
     * Places a cash-on-delivery order. Prices (running promotions included) and stock are
     * always read from the database: the client only sends variant ids and quantities, plus
     * optionally the price it showed, so a price changed in the meantime is refused.
     */
    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'phone' => preg_replace('/[\s.\-()]/', '', (string) $request->input('phone')),
            'email' => $request->filled('email') ? trim((string) $request->input('email')) : null,
        ]);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^(\+|00)?\d{9,15}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'wilaya_id' => ['required', 'integer', Rule::exists('wilayas', 'id')->where('delivers', true)],
            'commune' => ['required', 'string', 'max:100'],
            // A written address or a map link (Google Maps…) for the exact location.
            'address' => ['nullable', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:1000'],
            'expected_delivery_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.variant_id' => ['required', 'integer', 'distinct', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'items.*.expected_price' => ['sometimes', 'numeric', 'min:0'],
        ], [
            'required' => 'Ce champ est requis.',
            'max' => 'Ce champ est trop long.',
            'email' => 'L’adresse email n’est pas valide.',
            'phone.regex' => 'Le numéro de téléphone n’est pas valide.',
            'wilaya_id.required' => 'Choisissez votre wilaya.',
            'wilaya_id.exists' => 'Nous ne livrons pas dans cette wilaya.',
            'items.required' => 'Votre panier est vide.',
            'items.*.variant_id.exists' => 'Un article de votre panier n’existe plus.',
        ]);

        $wilaya = Wilaya::findOrFail($data['wilaya_id']);
        $this->ensureDeliveryPriceIsUnchanged($data, $wilaya);

        $order = DB::transaction(function () use ($data, $wilaya): Order {
            $variants = ProductVariant::with('product')
                ->whereIn('id', array_column($data['items'], 'variant_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $this->ensureStockIsAvailable($data['items'], $variants);
            $this->ensurePricesAreUnchanged($data['items'], $variants);

            $lines = collect($data['items'])->map(function (array $item) use ($variants): array {
                $variant = $variants[$item['variant_id']];
                $unitPrice = (float) $variant->product->current_price;

                return [
                    'product_id' => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'title' => $variant->product->title,
                    'size' => $variant->size,
                    'color' => $variant->color,
                    'unit_price' => $unitPrice,
                    'quantity' => $item['quantity'],
                    'line_total' => round($unitPrice * $item['quantity'], 2),
                ];
            });

            $order = Order::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'address' => $data['address'] ?? null,
                'wilaya_id' => $wilaya->id,
                'wilaya_name' => $wilaya->label,
                'commune' => $data['commune'],
                'note' => $data['note'] ?? null,
                'delivery_price' => $wilaya->delivery_price,
                'total' => round($lines->sum('line_total') + (float) $wilaya->delivery_price, 2),
            ]);

            $order->items()->createMany($lines->all());

            foreach ($data['items'] as $item) {
                $variants[$item['variant_id']]->decrement('stock', $item['quantity']);
            }

            return $order;
        });

        $order->load('items');
        $this->sendOrderEmails($order);

        return response()->json($order, 201);
    }

    /**
     * Notifies the shop and, when they left an email, confirms to the customer. The order is
     * already saved: a mail server failure is logged, never shown to the customer as an error.
     */
    private function sendOrderEmails(Order $order): void
    {
        $mails = [[config('mail.contact_address'), new NewOrderReceived($order)]];

        if ($order->email) {
            $mails[] = [$order->email, new OrderConfirmation($order)];
        }

        foreach ($mails as [$recipient, $mail]) {
            try {
                Mail::to($recipient)->send($mail);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * @param  array<int, array{variant_id: int, quantity: int}>  $items
     * @param  Collection<int, ProductVariant>  $variants
     */
    private function ensureStockIsAvailable(array $items, Collection $variants): void
    {
        $errors = [];

        foreach ($items as $index => $item) {
            $variant = $variants[$item['variant_id']];
            $label = "{$variant->product->title} ({$variant->size}, {$variant->color})";

            if ($variant->stock < $item['quantity']) {
                $errors["items.{$index}.quantity"] = $variant->stock > 0
                    ? "Stock insuffisant pour {$label} : {$variant->stock} disponible(s)."
                    : "{$label} est épuisé.";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Same rule for delivery: when the checkout sends the delivery price it showed for the
     * wilaya (null: "quoted by phone"), it must still be the current one.
     *
     * @param  array<string, mixed>  $data
     */
    private function ensureDeliveryPriceIsUnchanged(array $data, Wilaya $wilaya): void
    {
        if (! array_key_exists('expected_delivery_price', $data)) {
            return;
        }

        $expected = $data['expected_delivery_price'];
        $current = $wilaya->delivery_price;

        $unchanged = $expected === null || $current === null
            ? $expected === $current
            : abs((float) $expected - (float) $current) < 0.01;

        if (! $unchanged) {
            throw ValidationException::withMessages([
                'wilaya_id' => sprintf(
                    'Les frais de livraison pour %s ont changé : %s.',
                    $wilaya->name,
                    $current === null ? 'ils vous seront communiqués par téléphone' : Money::format($current),
                ),
            ]);
        }
    }

    /**
     * The customer is never charged a price they did not see: when the cart sends the price it
     * showed (a promotion may have started or ended since), it must match today's price.
     *
     * @param  array<int, array{variant_id: int, quantity: int, expected_price?: numeric}>  $items
     * @param  Collection<int, ProductVariant>  $variants
     */
    private function ensurePricesAreUnchanged(array $items, Collection $variants): void
    {
        $errors = [];

        foreach ($items as $index => $item) {
            if (! isset($item['expected_price'])) {
                continue;
            }

            $product = $variants[$item['variant_id']]->product;
            $currentPrice = (float) $product->current_price;

            if (abs((float) $item['expected_price'] - $currentPrice) >= 0.01) {
                $errors["items.{$index}.price"] = sprintf(
                    'Le prix de %s a changé : %s au lieu de %s.',
                    $product->title,
                    Money::format($currentPrice),
                    Money::format($item['expected_price']),
                );
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
