<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the shop a new order was placed.
 */
class NewOrderReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    /**
     * When the customer left an email, replying to this one answers them directly.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: $this->order->email
                ? [new Address($this->order->email, $this->order->customer_name)]
                : [],
            subject: "Nouvelle commande {$this->order->reference} — {$this->order->customer_name}",
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.orders.received');
    }
}
