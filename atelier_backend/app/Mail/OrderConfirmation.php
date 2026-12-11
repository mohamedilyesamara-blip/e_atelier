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
 * Confirms to the customer that their order was received.
 */
class OrderConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    /**
     * Replying to the confirmation reaches the shop's inbox.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address(config('mail.contact_address'), config('mail.from.name'))],
            subject: "Votre commande {$this->order->reference} est bien reçue",
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.orders.confirmation');
    }
}
