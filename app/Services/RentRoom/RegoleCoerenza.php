<?php

namespace App\Services\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Enums\TipoAnnuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use LogicException;
use App\Services\RentRoom\Violazione;

/**
 * Regole C: un singolo annuncio è coerente con i dati dell'appartamento e con la propria tipologia.
 * Non guarda gli altri annunci (compito di CoesistenzaAnnunci) né i formati dei campi (compito delle Form Request).
 * Non verifica a chi appartiene l'appartamento (C4): lo fanno la regola "exists" della Request e le Policy.
 *
 * La classe è pura: lavora su una bozza di annuncio (anche non salvata) con le relazioni già caricate,
 * e restituisce la prima violazione trovata, oppure null.
 */
class RegoleCoerenza
{
    /**
     * Verifica le regole C1, C2, C3 e C5, nell'ordine, e restituisce la prima violazione.
     * Il Cercasi alloggio non occupa nessuna unità: per lui non c'è nulla da verificare.
     *
     * La bozza deve avere caricate le relazioni usate: "stanza" per stanza e posto letto, e
     * "appartamento.stanze" per coinquilino e subentro (C5).
     *
     * @param  Annuncio  $bozza  l'annuncio da verificare, anche non ancora salvato
     * @return Violazione|null
     */
    public function verifica(Annuncio $bozza): ?Violazione
    {
        if ($bozza->tipo === TipoAnnuncio::RicercaAlloggio) {
            return null;
        }

        return $this->tipologiaAmmessa($bozza)
            ?? $this->stanzaCoerente($bozza)
            ?? $this->postoLettoInStanzaCondivisa($bozza)
            ?? $this->coinquiliniPresenti($bozza);
    }

    /**
     * C1: ogni tipo di annuncio ammette solo certe tipologie. L'offerta può essere intero, stanza o posto letto;
     * Cercasi coinquilino e Subentro solo stanza o posto letto.
     *
     * @param  Annuncio  $bozza
     * @return Violazione|null
     */
    private function tipologiaAmmessa(Annuncio $bozza): ?Violazione
    {
        $ammesse = match ($bozza->tipo) {
            TipoAnnuncio::OffertaAlloggio => TipologiaAlloggio::cases(),
            default => [TipologiaAlloggio::Stanza, TipologiaAlloggio::PostoLetto],
        };

        if (in_array($bozza->tipologia, $ammesse, true)) {
            return null;
        }

        return new Violazione(CodiceViolazione::TipologiaNonAmmessa, null, [
            'tipologia' => $bozza->tipologia?->etichetta() ?? 'nessuna unità',
        ]);
    }

    /**
     * C2: stanza e posto letto richiedono una stanza dell'appartamento dell'annuncio; l'appartamento intero non ne ha.
     *
     * @param  Annuncio  $bozza
     * @return Violazione|null
     */
    private function stanzaCoerente(Annuncio $bozza): ?Violazione
    {
        if ($bozza->tipologia === TipologiaAlloggio::AppartamentoIntero) {
            return null;
        }

        if ($bozza->stanza_id === null) {
            return new Violazione(CodiceViolazione::StanzaMancante);
        }

        $stanza = $this->relazioneCaricata($bozza, 'stanza');

        if ($stanza === null || (int) $stanza->appartamento_id !== (int) $bozza->appartamento_id) {
            return new Violazione(CodiceViolazione::StanzaNonDellAppartamento);
        }

        return null;
    }

    /**
     * C3: un posto letto si offre solo in una stanza con almeno 2 posti letto.
     * Si applica dopo C2, quindi la stanza esiste ed è dell'appartamento.
     *
     * @param  Annuncio  $bozza
     * @return Violazione|null
     */
    private function postoLettoInStanzaCondivisa(Annuncio $bozza): ?Violazione
    {
        if ($bozza->tipologia !== TipologiaAlloggio::PostoLetto || $bozza->stanza->posti_letto >= 2) {
            return null;
        }

        return new Violazione(CodiceViolazione::PostoLettoInStanzaSingola, null, ['stanza' => $bozza->stanza->nome]);
    }

    /**
     * C5: i coinquilini presenti (autore compreso) sono coerenti con i posti letto dell'appartamento.
     * - Cercasi coinquilino: devono essere meno dei posti totali, altrimenti non c'è un posto libero da offrire;
     * - Subentro: non più dei posti totali (l'autore lascia il proprio posto, quindi uno è libero per costruzione).
     * Il dato è facoltativo nel Subentro; se manca non c'è nulla da verificare (l'obbligo per il Cercasi
     * coinquilino lo controlla la Request).
     *
     * @param  Annuncio  $bozza
     * @return Violazione|null
     */
    private function coinquiliniPresenti(Annuncio $bozza): ?Violazione
    {
        $presenti = $bozza->coinquilini_presenti;

        if ($presenti === null) {
            return null;
        }

        $appartamento = $this->relazioneCaricata($bozza, 'appartamento');

        if ($appartamento === null || ! $appartamento->relationLoaded('stanze')) {
            throw new LogicException('Per verificare i coinquilini presenti servono appartamento e stanze già caricati.');
        }

        $totali = (int) $appartamento->stanze->sum('posti_letto');
        $parametri = ['totali' => $totali, 'presenti' => $presenti];

        if ($bozza->tipo === TipoAnnuncio::RicercaCoinquilino && $presenti >= $totali) {
            return new Violazione(CodiceViolazione::CoinquiliniNessunPostoLibero, null, $parametri);
        }

        if ($bozza->tipo === TipoAnnuncio::Subentro && $presenti > $totali) {
            return new Violazione(CodiceViolazione::CoinquiliniOltreCapienza, null, $parametri);
        }

        return null;
    }

    /**
     * Legge una relazione che deve essere già stata caricata: una regola pura non deve far partire
     * query nascoste. Restituisce null se la relazione è caricata ma vuota (es. un id che non esiste).
     *
     * @param  Annuncio  $bozza
     * @param  string  $relazione  stanza o appartamento
     * @return mixed
     *
     * @throws LogicException se la relazione non è stata caricata
     */
    private function relazioneCaricata(Annuncio $bozza, string $relazione): mixed
    {
        if (! $bozza->relationLoaded($relazione)) {
            throw new LogicException("La relazione «{$relazione}» della bozza deve essere già caricata.");
        }

        return $bozza->getRelation($relazione);
    }
}
