<?php

namespace App\Notifications\RentRoom;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Mail con il link per reimpostare la password di un utente RentRoom.
 * Estende la notifica standard di Laravel (ResetPassword) cambiando due cose:
 * il link, che punta alla rotta del modulo (rentroom.password.reset), e il testo, in italiano.
 * Il link NON usa ResetPassword::createUrlUsing(): è un'impostazione globale, già usata
 * da Studyroom in AppServiceProvider, che per un Utente RentRoom darebbe un link vuoto.
 */
class ReimpostaPassword extends ResetPassword
{
    /**
     * Costruisce il messaggio della mail.
     *
     * @param  mixed  $notifiable  l'Utente destinatario
     */
    public function toMail($notifiable): MailMessage
    {
        $url = $this->resetUrl($notifiable);
        $minuti = config('auth.passwords.rentroom_utenti.expire');

        return (new MailMessage)
            ->subject('Reimposta la tua password — RentRoom')
            ->greeting('Ciao '.$notifiable->nome.'!')
            ->line('Hai ricevuto questa email perché abbiamo ricevuto una richiesta di reimpostazione della password per il tuo account.')
            ->action('Reimposta password', $url)
            ->line("Il link scade tra {$minuti} minuti.")
            ->line('Se non hai richiesto la reimpostazione, puoi ignorare questa email.')
            ->salutation('Un saluto, il team di RentRoom');
    }

    /**
     * Costruisce il link di reimpostazione, con token ed email, verso la rotta del modulo.
     * L'ultimo parametro di route() (false) produce un percorso relativo, che url() completa.
     *
     * @param  mixed  $notifiable  l'Utente destinatario
     */
    protected function resetUrl($notifiable): string
    {
        return url(route('rentroom.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));
    }
}