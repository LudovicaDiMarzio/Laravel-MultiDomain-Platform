<?php

namespace App\Models\RentRoom;

use App\Models\RentRoom\Enums\RuoloUtente;
use App\Models\RentRoom\Enums\StatoAbitativo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Utente extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $connection = 'rentroom'; // Specifica la connessione al database per il modulo RentRoom
    protected $table = 'utenti'; // Specifica il nome della tabella per il modello Utente (per la pluralizzazione italiana)

    protected $fillable = [
        'ruolo',
        'stato_abitativo',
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
            'stato_abitativo' => StatoAbitativo::class,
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
}
