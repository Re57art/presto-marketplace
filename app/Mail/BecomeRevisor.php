<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class BecomeRevisor extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;

    public string $why;

    public ?string $pastExperience;

    // il CV viaggia dentro la mail in coda, così non resta salvato sul server
    public string $curriculum;

    public string $curriculumName;

    public string $token;

    public function __construct(User $user, string $why, ?string $pastExperience, string $curriculum, string $curriculumName, string $token)
    {
        $this->token = $token;
        $this->user = $user;
        $this->why = $why;
        $this->pastExperience = $pastExperience;
        $this->curriculum = base64_encode($curriculum);
        $this->curriculumName = $curriculumName;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "L'utente ".$this->user->name.' vuole diventare revisore.',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.become-revisor',
            with: [
                // firma solo su percorso e parametri: il link resta valido anche se l'host cambia (proxy, APP_URL)
                'confirmUrl' => url(URL::temporarySignedRoute('admin.confirmRevisor', now()->addDays(7), ['token' => $this->token], absolute: false)),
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
        return [
            Attachment::fromData(fn () => base64_decode($this->curriculum), $this->curriculumName),
        ];
    }
}
