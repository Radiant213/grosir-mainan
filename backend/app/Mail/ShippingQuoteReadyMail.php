<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ShippingQuoteReadyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order
    ) {}

    public function envelope(): Envelope
    {
        $ref = $this->order->invoice_number ?: $this->order->order_number;

        return new Envelope(
            subject: 'Ongkir Kargo Ditetapkan & Invoice Siap Dibayar #' . $ref . ' - ' . config('app.name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.orders.shipping-quote-ready',
        );
    }
}
