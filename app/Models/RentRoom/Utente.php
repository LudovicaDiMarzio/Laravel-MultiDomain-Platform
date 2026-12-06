<?php

namespace App\Models\RentRoom;

use App\Models\RentRoom\Enums\RuoloUtente;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\RentRoom\VerificaEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\RentRoom\ReimpostaPassword;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Utente extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $connection = 'rentroom'; // Specifica la connessione al database per il modulo RentRoom
    protected $table = 'utenti'; // Specifica il nome della tabella per il modello Utente (per la pluralizzazione italiana)

    protected $fillable = [
        'ruolo',
        'nome',
        'cognome',
        'email',
        'password',
        'telefono',
        'data_nascita',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'ruolo' => RuoloUtente::class,
            'data_nascita' => 'date',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isStudente(): bool
    {
        return $this->ruolo === RuoloUtente::Studente;
    }

    public function isProprietario(): bool
    {
        return $this->ruolo === RuoloUtente::Proprietario;
    }

    /**
     * Invia la mail di verifica dell'indirizzo email.
     * Sostituisce il comportamento standard per usare la notifica di RentRoom:
     * quella di Laravel costruisce il link con il nome di rotta "verification.verify",
     * che appartiene a Studyroom.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerificaEmail);
    }

    /**
     * Invia la mail con il link per reimpostare la password.
     * Sostituisce il comportamento standard per usare la notifica di RentRoom
     * (link verso le rotte del modulo, testo in italiano).
     *
     * @param  string  $token  token generato dal broker delle password
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ReimpostaPassword($token));
    }

        /**
     * Gli appartamenti inseriti da questo utente sulla piattaforma.
     */
    public function appartamenti(): HasMany
    {
        return $this->hasMany(Appartamento::class, 'inserito_da_id');
    }

    /**
     * Gli annunci pubblicati da questo utente.
     */
    public function annunci(): HasMany
    {
        return $this->hasMany(Annuncio::class, 'autore_id');
    }
}
