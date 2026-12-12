<?php

namespace App\Mail;

use App\Models\Enquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewEnquiryStaffMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Enquiry $enquiry)
    {
    }

    public function envelope(): Envelope
    {
        $what = $this->enquiry->type === 'callback' ? 'Callback request' : 'Enquiry';

        return new Envelope(subject: "New {$what} from {$this->enquiry->name}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.new-enquiry-staff');
    }
}
