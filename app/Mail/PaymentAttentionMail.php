<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells staff a payment needs a human decision (arrived late, paid twice, or the amount does not match). */
class PaymentAttentionMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public string $reason)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Payment needs attention: order {$this->order->order_number}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.payment-attention');
    }
}
