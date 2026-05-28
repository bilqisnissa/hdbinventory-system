<?php

namespace App\Mail;

use App\Models\StockOut;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class StockOutApprovalMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public StockOut $stockOut) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[Inventory] Permintaan Approval Stok Keluar — {$this->stockOut->reference_number}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.stock-out-approval',
            with: [
                'approveUrl' => URL::signedRoute('stock-out.approve.email', $this->stockOut),
                'rejectUrl'  => URL::signedRoute('stock-out.reject.form', $this->stockOut),
            ]
        );
    }
}
