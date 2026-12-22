<?php

namespace App\Models\RentRoom;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Appartamento inserito sulla piattaforma.
 * Esiste a prescindere dagli annunci: può averne zero, uno o più, pubblicati in momenti diversi.
 */
class Appartamento extends Model
{
    use HasFactory;

    protected $connection = 'rentroom';
    protected $table = 'appartamenti';

    /**
     * Campi compilabili in blocco.
     * 
     * @var list<string>
     */
    protected $fillable = [
        'citta',
        'zona',
        'indirizzo',
        'descrizione',
        'numero_bagni',
        'superficie',
        'latitudine',
        'longitudine',
    ];

    /**
     * Conversioni automatiche dei tipi di dato.
     * 
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numero_bagni' => 'integer',
            'superficie' => 'integer',
            'latitudine' => 'float',
            'longitudine' => 'float',
        ];
    }

    /**
     * Registra gli eventi del ciclo di vita del Model.
     * Genera un codice univoco nel formato RR-XXXXXX prima del salvataggio su database.
     * Nota: il metodo booted() è predisposto da Laravel per registrare i comportamenti
     * personalizzati del Model, dopo che l'inizializzazione è stata completata (confr. booting() e boot()).
     */
    protected static function booted(): void
    {
        // Definiamo un Model Event. static::creating() registra una funzione da eseguire
        // immediatiamente prima che un nuovo appartamento venga salvato nel db
        static::creating(function (Appartamento $appartamento) {
            if (empty($appartamento->codice)) {
                $alfabeto = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

                do {
                    $suffisso = '';
                    for ($i = 0; $i < 6; $i++) {
                        $suffisso .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
                    }
                    $codice = 'RR-' . $suffisso;
                } while (static::where('codice', $codice)->exists());

                $appartamento->codice = $codice;
            }
        });
    }


    /**
     * Restituisce il proprietario a cui appartiene l'immobile.
     * 
     * @return BelongsTo<Utente, $this>
     */
    public function proprietario(): BelongsTo
    {
        return $this->belongsTo(Utente::class, 'proprietario_id');
    }

    /**
     * Le stanze dell'appartamento.
     * 
     * @return HasMany<Stanza, $this>
     */
    public function stanze(): HasMany
    {
        return $this->hasMany(Stanza::class, 'appartamento_id');
    }

    /**
     * Gli annunci che riguardano questo appartamento (offerte, coinquilini, subentri).
     * 
     * @return HasMany<Annuncio, $this>
     */
    public function annunci(): HasMany
    {
        return $this->hasMany(Annuncio::class, 'appartamento_id');
    }

    /**
     * Cerca un appartamento dal suo codice (RR-XXXXXX), ignorando maiuscole e spazi.
     * Restituisce null se il codice è vuoto o non esiste.
     */
    public static function daCodice(?string $codice): ?self
    {
        $codice = Str::upper(trim((string) $codice));

        return $codice === '' ? null : static::where('codice', $codice)->first();
    }

    /**
     * Indica se l'utente è il proprietario dell'appartamento.
     * 
     * @param Utente $utente
     * @return bool
     */
    public function appartieneA(Utente $utente): bool
    {
        // (int): la colonna non ha un cast e potrebbe arrivare come testo.
        return (int) $this->proprietario_id === $utente->id;
    }
}