<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PreasenceOtpResetNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly string $otp)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode OTP Reset Password — Preasence PT Edrea Global Group')
            ->view('emails.otp-reset', [
                'user' => $notifiable,
                'otp' => $this->otp,
                'requestedAt' => now('Asia/Jakarta')->format('d M Y, H:i').' WIB',
            ]);
    }
}
