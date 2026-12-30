<?php

namespace App\Models\RentRoom;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Appartamento inserito sulla piattaforma.
 * Esiste a prescindere dagli annunci: può averne zero, uno o più, pubblicati in momenti diversi.
 * 
 * Sa anche quanto dista da un polo univeritario. La distanza è una relazione calcolata dalle coordinate
 * (non un dato salvato) ed il calcolo esiste in due versioni da tenere allineate: distanzaKmDa() in PHP,
 * per singola card, ed espressioneDistanzaKm() in SQL, per filtrare ed ordinare gli annunci.
 */
class Appartamento extends Model
{
    use HasFactory;

    /**
     * Raggio medio della Terra in km, per il calcolo della distanza tra due coordinate (formula dell'haversine).
     */
    public const RAGGIO_TERRA_KM = 6371.0;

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

    /**
     * Le zone degli appartamenti che hanno almeno un annuncio nel catalogo (attivo e con un alloggio), in ordine
     * alfabetico. Servono come suggerimenti nel campo "Dove" della barra di ricerca: così non si suggerisce
     * una zona che darebbe zero risultati.
     *
     * @return Collection<int, string>
     */
    public static function zoneNelCatalogo(): Collection
    {
        return static::whereNotNull('zona')
            ->whereHas('annunci', fn (Builder $annunci) => $annunci->attivi()->conAlloggio())
            ->distinct()
            ->orderBy('zona')
            ->pluck('zona');
    }

    // ------------------------------------------------------------------
    // Distanza dai poli universitari
    // ------------------------------------------------------------------

    /**
     * Distanza in km, in linea d'aria, tra questo appartamento ed un polo (formula dell'haversine).
     * È la versione PHP del calcolo: quella SQL è espressioneDistanzaKm(). Vanno tenute allineate.
     *
     * @param PoloUniversitario $polo
     * @return float
     */
    public function distanzaKmDa(PoloUniversitario $polo): float
    {
        $differenzaLat = deg2rad($polo->latitudine - $this->latitudine);
        $differenzaLng = deg2rad($polo->longitudine - $this->longitudine);

        $a = sin($differenzaLat / 2) ** 2
            + cos(deg2rad($this->latitudine)) * cos(deg2rad($polo->latitudine)) * sin($differenzaLng / 2) ** 2;

        // min(1, ...): un errore di arrotondamento non deve portare l'argomento di sqrt() oltre 1.
        return 2 * self::RAGGIO_TERRA_KM * asin(sqrt(min(1, $a)));
    }

    /**
     * Il polo vicino all'appartamento, con la distanza in km, oppure null se nessun polo è entro
     * PoloUniversitario::RAGGIO_VICINANZA_KM (non tutti gli appartamenti sono vicini ad un polo).
     *
     * Se l'utente ha scelto un polo si guarda solo quello: l'informazione utile è "quanto dista dal polo
     * che mi interessa". Altrimenti si prende il più vicino tra quelli entro il raggio.
     *
     * @param Collection<int, PoloUniversitario> $poli tutti i poli (si caricano una volta sola per pagina)
     * @param PoloUniversitario|null $preferito il polo scelto dall'utente, se c'è
     * @return array{polo: PoloUniversitario, km: float}|null
     */
    public function poloVicino(Collection $poli, ?PoloUniversitario $preferito = null): ?array
    {
        $migliore = null;

        foreach ($preferito ? [$preferito] : $poli as $polo) {
            $km = $this->distanzaKmDa($polo);

            if ($km <= PoloUniversitario::RAGGIO_VICINANZA_KM && ($migliore === null || $km < $migliore['km'])) {
                $migliore = ['polo' => $polo, 'km' => $km];
            }
        }

        return $migliore;
    }

    /**
     * Espressione SQL della distanza in km tra la riga di "appartamenti" ed un polo (versione SQL
     * di distanzaKmDa()). Contiene tre segnaposto "?", i cui valori sono nel secondo elemento restituito,
     * nell'ordine in cui vanno passati. Va usata in una query che ha la tabella "appartamenti".
     *
     * @param PoloUniversitario $polo
     * @return array{0: string, 1: list<float>} l'espressione e i suoi valori
     */
    public static function espressioneDistanzaKm(PoloUniversitario $polo): array
    {
        // LEAST(1, ...) ha lo stesso scopo di min(1, ...) nella versione PHP.
        $sql = '2 * ' . self::RAGGIO_TERRA_KM . ' * ASIN(SQRT(LEAST(1, '
            . 'POW(SIN(RADIANS(appartamenti.latitudine - ?) / 2), 2) '
            . '+ COS(RADIANS(?)) * COS(RADIANS(appartamenti.latitudine)) '
            . '* POW(SIN(RADIANS(appartamenti.longitudine - ?) / 2), 2))))';

        return [$sql, [$polo->latitudine, $polo->latitudine, $polo->longitudine]];
    }

    /**
     * Appartamenti entro una certa distanza da un polo.
     * Nota: si usa come scope (Appartamento::entroKmDa($polo, 2)) ed anche dentro whereHas('appartamento', ...).
     *
     * @param Builder<Appartamento> $query
     * @param PoloUniversitario $polo
     * @param float $km distanza massima, compresa
     * @return void
     */
    public function scopeEntroKmDa(Builder $query, PoloUniversitario $polo, float $km): void
    {
        [$sql, $valori] = self::espressioneDistanzaKm($polo);

        $query->whereRaw("{$sql} <= ?", [...$valori, $km]);
    }
}