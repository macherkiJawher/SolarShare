<?php

namespace App\Notifications;

use App\Models\EmailOtpChallenge;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $code,
        public readonly string $purpose,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isVerification = $this->purpose === EmailOtpChallenge::PURPOSE_EMAIL_VERIFICATION;

        return (new MailMessage)
            ->subject($isVerification ? 'Vérification de votre adresse e-mail — SolarShare' : 'Code de réinitialisation — SolarShare')
            ->greeting('Bonjour '.$notifiable->name)
            ->line($isVerification
                ? 'Saisissez ce code sur SolarShare pour vérifier votre adresse e-mail :'
                : 'Saisissez ce code sur SolarShare pour réinitialiser votre mot de passe :')
            ->line($this->code)
            ->line('Ce code expire dans '.(int) config('services.otp.expires_minutes', 10).' minutes et ne peut être utilisé qu’une seule fois.')
            ->line('Ne communiquez ce code à personne. SolarShare ne vous le demandera jamais par téléphone.');
    }
}
