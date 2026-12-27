<?php

namespace App\Services\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Enums\TipoAnnuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use App\Models\RentRoom\Stanza;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use LogicException;

/**
 * Regole su quali annunci possono coesistere. Riunisce due punti di vista sullo stesso problema:
 * - perAlloggio(): i limiti dell'alloggio (regole D), guardando gli annunci attivi dell'appartamento, di chiunque;
 * - perAutore(): i limiti dell'autore (regole A), guardando gli annunci aperti dello stesso studente.
 * La non sovrapposizione tra unità e la capienza dei posti letto (D1 e D2) sono scritte una volta sola
 * (sovrapposizione()) e applicate a entrambi gli insiemi.
 *
 * La classe è pura: riceve annunci già caricati e restituisce una Violazione, oppure null. Non fa query, non
 * apre transazioni, non produce testi. Chi la chiama carica gli insiemi con gli scope di Annuncio
 * (attivi() o aperti(), insieme a diAppartamento() o diAutore()).
 *
 * Il candidato è l'annuncio che sta per entrare nell'insieme: può essere una bozza non ancora salvata, oppure
 * un annuncio già salvato che si rinnova o si approva; in quel caso, se compare anche nell'insieme, viene escluso
 * (un annuncio non è in conflitto con se stesso). Per un posto letto il candidato deve avere la relazione
 * "stanza" già caricata, perché serve la capienza.
 */
class CoesistenzaAnnunci
{
    /**
     * Regole D1 e D2: l'annuncio può diventare attivo senza sovrapporsi agli altri annunci attivi dell'appartamento?
     *
     * @param  Annuncio  $candidato  l'annuncio che sta per diventare attivo
     * @param  Collection<int, Annuncio>  $attivi  gli annunci attivi dell'appartamento, di qualunque autore
     * @return Violazione|null  la regola violata, oppure null se non ci sono conflitti
     */
    public function perAlloggio(Annuncio $candidato, Collection $attivi): ?Violazione
    {
        return $this->sovrapposizione($candidato, $this->senzaCandidato($candidato, $attivi));
    }

    /**
     * Regole A1-A4: l'annuncio può entrare tra gli annunci aperti dello studente?
     *
     * @param  Annuncio  $candidato  l'annuncio dello studente che sta per diventare aperto
     * @param  Collection<int, Annuncio>  $aperti  gli annunci aperti dello stesso autore (su qualunque appartamento)
     * @return Violazione|null  la regola violata, oppure null se non ci sono conflitti
     */
    public function perAutore(Annuncio $candidato, Collection $aperti): ?Violazione
    {
        $altri = $this->senzaCandidato($candidato, $aperti);

        // Prima i limiti sui tipi di annuncio (A1-A3), poi D1/D2 applicate agli annunci dello studente (A4).
        return $this->limitiDiTipo($candidato, $altri)
            ?? $this->sovrapposizione($candidato, $altri, comeLimiteDellAutore: true);
    }

    /**
     * Regole D1 e D2, applicate a un insieme di annunci. Le unità sono annidate (appartamento, stanza, posto letto):
     * - D1: due annunci non possono occupare la stessa unità né una contenuta nell'altra. Stanze diverse
     *   sono compatibili; due posti letto della stessa stanza non si sovrappongono (li limita D2);
     * - D2: gli annunci per posto letto in una stanza sono al massimo quanti i suoi posti letto.
     * Un annuncio senza appartamento (il cercasi alloggio) non occupa nessuna unità.
     *
     * @param  Annuncio  $candidato
     * @param  Collection<int, Annuncio>  $altri  gli altri annunci dell'insieme (il candidato è già escluso)
     * @param  bool  $comeLimiteDellAutore  se vero, il codice è quello della variante per l'autore (A4)
     * @return Violazione|null
     */
    private function sovrapposizione(Annuncio $candidato, Collection $altri, bool $comeLimiteDellAutore = false): ?Violazione
    {
        if ($candidato->appartamento_id === null) {
            return null;
        }

        // Solo gli annunci dello stesso appartamento possono sovrapporsi (per D lo sono già; per A l'insieme
        // dell'autore può comprendere appartamenti diversi).
        // Il filter tiene solo gli annunci dello stesso appartamente del candidato e scarta gli altri.
        $altri = $altri->filter(fn (Annuncio $altro) => (int) $altro->appartamento_id === (int) $candidato->appartamento_id);

        if ($altri->isEmpty()) {
            return null;
        }

        // Crea la violazione con il codice giusto per l'insieme considerato.
        $violazione = fn (CodiceViolazione $codice, Collection $annunci, array $parametri = []) => new Violazione(
            $comeLimiteDellAutore ? $codice->comeLimiteDellAutore() : $codice,
            $annunci,
            $parametri
        );

        // D1: l'appartamento è già offerto per intero, quindi nessun altro annuncio è ammesso.
        $interi = $altri->where('tipologia', TipologiaAlloggio::AppartamentoIntero);

        if ($interi->isNotEmpty()) {
            return $violazione(CodiceViolazione::AppartamentoGiaOfferto, $interi);
        }

        // D1 (l'altra direzione della stessa regola): per offrire l'intero non deve esserci nessun altro annuncio.
        if ($candidato->tipologia === TipologiaAlloggio::AppartamentoIntero) {
            return $violazione(CodiceViolazione::AppartamentoNonLibero, $altri);
        }

        // Da qui il candidato è una stanza o un posto letto: contano solo gli annunci su quella stanza.
        $suStanza = $altri->where('stanza_id', $candidato->stanza_id);

        // D1: una stanza offerta per intero esclude ogni altro annuncio su quella stanza, posti letto compresi.
        if ($candidato->tipologia === TipologiaAlloggio::Stanza && $suStanza->isNotEmpty()) {
            return $violazione(CodiceViolazione::StanzaNonLibera, $suStanza);
        }

        if ($candidato->tipologia === TipologiaAlloggio::PostoLetto) {
            // D1: non si offre un posto letto in una stanza già offerta per intero.
            $stanzeIntere = $suStanza->where('tipologia', TipologiaAlloggio::Stanza);

            if ($stanzeIntere->isNotEmpty()) {
                return $violazione(CodiceViolazione::StanzaGiaOfferta, $stanzeIntere);
            }

            // D2: gli annunci per posto letto non superano i posti della stanza.
            $postiLetto = $suStanza->where('tipologia', TipologiaAlloggio::PostoLetto);
            $capienza = $this->stanzaDi($candidato)->posti_letto;

            if ($postiLetto->count() >= $capienza) {
                return $violazione(CodiceViolazione::PostiLettoEsauriti, $postiLetto, ['posti' => $capienza]);
            }
        }

        return null;
    }

    /**
     * Regole A1-A3, che riguardano i tipi di annuncio dello studente e non le unità:
     * - A1: al massimo un Cercasi alloggio e un Subentro aperti;
     * - A2: incompatibilità tra tipi (compatibili solo Cercasi alloggio e Subentro);
     * - A3: tutti i Cercasi coinquilino aperti riguardano lo stesso appartamento.
     *
     * @param  Annuncio  $candidato
     * @param  Collection<int, Annuncio>  $altri  gli altri annunci aperti dello stesso autore
     * @return Violazione|null
     */
    private function limitiDiTipo(Annuncio $candidato, Collection $altri): ?Violazione
    {
        $tipo = $candidato->tipo;

        // A1: un solo Cercasi alloggio, un solo Subentro.
        if ($tipo === TipoAnnuncio::RicercaAlloggio || $tipo === TipoAnnuncio::Subentro) {
            $stessoTipo = $altri->where('tipo', $tipo);

            if ($stessoTipo->isNotEmpty()) {
                return new Violazione(
                    $tipo === TipoAnnuncio::RicercaAlloggio ? CodiceViolazione::CercasiGiaAperto : CodiceViolazione::SubentroGiaAperto,
                    $stessoTipo
                );
            }
        }

        // A2: tipi che non possono coesistere con quello del candidato.
        $incompatibili = $altri->whereIn('tipo', $this->tipiIncompatibili($tipo));

        if ($incompatibili->isNotEmpty()) {
            // Il testo nomina tutti i tipi incompatibili presenti (un Cercasi coinquilino può torvarsi contro
            // sia un Cercasi alloggio sia un Subentro), così è coerente con l'elenco degli annunci da chiudere.
            $altri = $incompatibili
                ->map(fn (Annuncio $altro) => '«' . $altro->tipo->etichetta() . '»')
                ->unique()
                ->values()
                ->all();

            return new Violazione(CodiceViolazione::TipiIncompatibili, $incompatibili, [
                'tipo' => $tipo->etichetta(),
                'altro' => Arr::join($altri, ', ', ' e '),
            ]);
        }

        // A3: i Cercasi coinquilino (anche più di uno, su unità diverse) riguardano lo stesso appartamento.
        // Un candidato senza appartamento (il form prima della scelta del codice) non si confronta ancora.
        if ($tipo === TipoAnnuncio::RicercaCoinquilino && $candidato->appartamento_id !== null) {
            $altroAppartamento = $altri
                ->where('tipo', TipoAnnuncio::RicercaCoinquilino)
                ->filter(fn (Annuncio $altro) => (int) $altro->appartamento_id !== (int) $candidato->appartamento_id);

            if ($altroAppartamento->isNotEmpty()) {
                return new Violazione(CodiceViolazione::AltroAppartamento, $altroAppartamento);
            }
        }

        return null;
    }

    /**
     * I tipi di annuncio che non possono essere aperti insieme a quello indicato (regola A2).
     * Restano compatibili soltanto Cercasi alloggio e Subentro.
     *
     * @param  TipoAnnuncio  $tipo
     * @return list<TipoAnnuncio>
     */
    private function tipiIncompatibili(TipoAnnuncio $tipo): array
    {
        return match ($tipo) {
            TipoAnnuncio::RicercaAlloggio => [TipoAnnuncio::RicercaCoinquilino],
            TipoAnnuncio::RicercaCoinquilino => [TipoAnnuncio::RicercaAlloggio, TipoAnnuncio::Subentro],
            TipoAnnuncio::Subentro => [TipoAnnuncio::RicercaCoinquilino],
            TipoAnnuncio::OffertaAlloggio => [],
        };
    }

    /**
     * Toglie il candidato dall'insieme: un annuncio già salvato (che si rinnova o si approva) non è in
     * conflitto con se stesso. Una bozza non salvata non ha chiave e non coincide con nessuno.
     *
     * @param  Annuncio  $candidato
     * @param  Collection<int, Annuncio>  $insieme
     * @return Collection<int, Annuncio>
     */
    private function senzaCandidato(Annuncio $candidato, Collection $insieme): Collection
    {
        return $insieme->reject(fn (Annuncio $annuncio) => $annuncio->is($candidato));
    }

    /**
     * La stanza del candidato, che deve essere già stata caricata: una regola pura non deve far partire
     * query nascoste leggendo una relazione non caricata.
     *
     * @param  Annuncio  $annuncio
     * @return Stanza
     *
     * @throws LogicException se la relazione non è stata caricata o la stanza non esiste
     */
    private function stanzaDi(Annuncio $annuncio): Stanza
    {
        if (! $annuncio->relationLoaded('stanza') || $annuncio->stanza === null) {
            throw new LogicException('Per valutare un posto letto serve la stanza del candidato, già caricata.');
        }

        return $annuncio->stanza;
    }
}
