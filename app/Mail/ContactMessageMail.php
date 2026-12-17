<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Admin copy of a contact-form message. Queued (audit H9) so a slow
 * SMTP server never blocks the visitor's request; the message is
 * always stored first and readable in the admin inbox regardless.
 */
class ContactMessageMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public ContactMessage $contact) {}

    public function envelope(): Envelope
    {
        $label = $this->contact->subjectLabel();

        return new Envelope(subject: 'আলোচক — যোগাযোগ ফরম'.($label ? ": {$label}" : ''));
    }

    public function content(): Content
    {
        $body = "আলোচক যোগাযোগ ফরম\n\n"
            ."নাম: {$this->contact->name}\n"
            ."ইমেইল: {$this->contact->email}\n"
            .($this->contact->subjectLabel() ? "বিষয়: {$this->contact->subjectLabel()}\n" : '')
            ."\n"
            .$this->contact->message;

        return new Content(htmlString: nl2br(e($body)));
    }
}
