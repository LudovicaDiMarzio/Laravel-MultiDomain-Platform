<?php

namespace App\Notifications\RentRoom;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

/**
 * Mail di verifica dell'indirizzo email per gli utenti di RentRoom.
 * Estende la notifica standard di Laravel (VerifyEmail) cambiando due cose:
 * il link, che punta alla rotta del modulo (rentroom.verification.verify
 * invece di verification.verify, che è di Studyroom), e il testo, in italiano.
 */
class VerificaEmail extends VerifyEmail
{
    /**
     * Costruisce il messaggio della mail.
     *
     * @param  mixed  $notifiable  l'Utente destinatario
     */
    public function toMail($notifiable): MailMessage
    {
        $url = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Conferma il tuo indirizzo email — RentRoom')
            ->greeting('Ciao '.$notifiable->nome.'!')
            ->line('Grazie per esserti registrato su RentRoom. Clicca sul pulsante per confermare il tuo indirizzo email.')
            ->action('Verifica indirizzo email', $url)
            ->line('Se non hai creato un account su RentRoom, puoi ignorare questa email.')
            ->salutation('Un saluto, il team di RentRoom');
    }

    /**
     * Genera il link di verifica firmato e a scadenza.
     * "Firmato" vuol dire che Laravel aggiunge una firma all'indirizzo: se qualcuno
     * modifica il link (per esempio l'id), la rotta con middleware "signed" lo rifiuta.
     *
     * @param  mixed  $notifiable  l'Utente destinatario
     */
    protected function verificationUrl($notifiable): string
    {
        return URL::temporarySignedRoute(
            'rentroom.verification.verify',
            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );
    }
}