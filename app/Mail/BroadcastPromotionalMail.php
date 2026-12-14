<?php

namespace App\Mail;

use App\Models\BroadcastCampaign;
use App\Models\Product;
use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BroadcastPromotionalMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * The unsubscribe URL for this recipient.
     */
    public string $unsubscribeUrl;

    /**
     * Create a new message instance.
     *
     * @param  Collection<int, Product>  $products
     */
    public function __construct(
        public BroadcastCampaign $campaign,
        public Collection $products,
        public string $recipientEmail,
        ?string $unsubscribeUrl = null
    ) {
        if ($unsubscribeUrl) {
            $this->unsubscribeUrl = $unsubscribeUrl;
        } else {
            $subscriber = Subscriber::where('email', $recipientEmail)->first();
            $this->unsubscribeUrl = $subscriber
                ? route('newsletter.unsubscribe', $subscriber->uuid)
                : url('/contact');
        }
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->campaign->title,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.broadcast_promotional',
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
