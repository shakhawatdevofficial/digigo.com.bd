<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderCompletedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * The number of times the queued job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 60;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Order $order
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $this->order->loadMissing('items');

        $hasDigital = $this->order->hasDigitalItems();
        $hasPhysical = $this->order->hasPhysicalItems();

        if ($hasDigital && ! $hasPhysical) {
            $subject = 'Service Activated! Order #'.$this->order->order_number.' - '.setting('site_name', 'DigiGo');
        } elseif ($hasPhysical && ! $hasDigital) {
            $subject = 'Order Delivered! #'.$this->order->order_number.' - '.setting('site_name', 'DigiGo');
        } else {
            $subject = 'Order Completed & Delivered! #'.$this->order->order_number.' - '.setting('site_name', 'DigiGo');
        }

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.order_completed',
            with: [
                'order' => $this->order->loadMissing(['items.product', 'user']),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
