<?php

namespace App\Mail;

use App\Models\Distributor;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DistributorRestockMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, array{name: string, barcode: string, stock: int, min_stock: int, qty: int, unit: string}>  $items
     */
    public function __construct(
        public Distributor $distributor,
        public string $emailSubject,
        public array $items,
        public ?string $notes,
        public string $requestedBy,
        public ?string $poNumber = null,
        public ?int $totalAmount = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->emailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.distributor-restock',
        );
    }
}
