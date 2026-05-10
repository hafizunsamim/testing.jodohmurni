<?php

namespace App\Mail;

use App\Models\HelpdeskTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class HelpdeskTicketSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public HelpdeskTicket $ticket
    ) {
    }

    public function build(): self
    {
        return $this->subject('JodohMurni — Tiket helpdesk ' . $this->ticket->ticket_number)
            ->to($this->ticket->reporter_email)
            ->view('emails.helpdesk-ticket-submitted');
    }
}
