<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerifyEmailMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public string $verificationUrl;
    public string $expiresIn;

    public function __construct(
        public readonly User $user,
        public readonly string $token,
        public readonly Carbon $expiresAt
    ) {
        $frontendUrl = config('skillswap.frontend_url', config('app.url'));
        $encodedEmail = urlencode($user->email);
        
        $this->verificationUrl = "{$frontendUrl}/verify-email?token={$token}&email={$encodedEmail}";
        $this->expiresIn = '1 hour';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verify your SkillSwap email',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.verify-email',
            with: [
                'user' => $this->user,
                'verificationUrl' => $this->verificationUrl,
                'token' => $this->token,
                'expiresIn' => $this->expiresIn,
                'expiresAt' => $this->expiresAt,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
