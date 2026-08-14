<?php

namespace App\Mail;

use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingTicketMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tiket E-Cinema '.$this->booking->booking_code.' - '.$this->booking->showtime->movie->title,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.booking-ticket');
    }

    public function attachments(): array
    {
        $this->booking->loadMissing(['showtime.movie', 'showtime.studio', 'bookingSeats.seat', 'bookingSnacks']);

        $pdf = Pdf::loadView('booking.ticket', ['booking' => $this->booking]);
        $pdf->setPaper('a5', 'landscape');

        return [
            Attachment::fromData(fn () => $pdf->output(), 'tiket-'.$this->booking->booking_code.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
