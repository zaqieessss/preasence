<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class PreasenceResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $expireMinutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject('Verifikasi Reset Password — Preasence PT Edrea Global Group')
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Kami menerima permintaan untuk mengatur ulang password akun Preasence Anda.')
            ->action('Reset Password Sekarang', $url)
            ->line("Tautan verifikasi ini hanya berlaku selama {$expireMinutes} menit.")
            ->line('Jika Anda tidak merasa mengajukan perubahan password, abaikan email ini.');
    }
}
