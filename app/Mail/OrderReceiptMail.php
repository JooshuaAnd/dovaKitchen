<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
    }

    public function envelope(): Envelope
    {
        $statusLabel = match ($this->order->payment_status) {
            'paid' => 'LUNAS',
            'awaiting_verification' => 'Bukti Diterima',
            default => 'Menunggu Pembayaran',
        };

        return new Envelope(
            subject: "Struk Pemesanan [{$statusLabel}] (#{$this->order->order_code}) - Dova Kitchen",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-receipt',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
