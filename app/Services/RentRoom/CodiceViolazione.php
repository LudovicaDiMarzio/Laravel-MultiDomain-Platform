<?php

namespace App\Services\RentRoom;

/**
 * Codice che identifica la regola di business violata. Il valore (stringa) è anche la chiave del testo
 * nel file lang/it/rentroom.php (sezione "violazioni"): ogni caso dell'enum deve avere il suo testo.
 * I casi sono raggruppati per famiglia di regole: D, A, C, I (vedi il documento delle regole).
 */
enum CodiceViolazione: string
{
    // ---- D: disponibilità dell'alloggio (annunci attivi di chiunque sullo stesso appartamento)
    case AppartamentoGiaOfferto = 'appartamento_gia_offerto';
    case AppartamentoNonLibero = 'appartamento_non_libero';
    case StanzaNonLibera = 'stanza_non_libera';
    case StanzaGiaOfferta = 'stanza_gia_offerta';
    case PostiLettoEsauriti = 'posti_letto_esauriti';

    // ---- A: limiti dell'autore (annunci aperti dello stesso studente)
    case CercasiGiaAperto = 'cercasi_gia_aperto';
    case SubentroGiaAperto = 'subentro_gia_aperto';
    case TipiIncompatibili = 'tipi_incompatibili';
    case AltroAppartamento = 'altro_appartamento';
    // A4 è la stessa regola di D1/D2 applicata agli annunci dello studente: stesso fatto, testo diverso ("hai già...")
    case AutoreStanzaOccupata = 'autore_stanza_occupata';
    case AutoreStanzaGiaIntera = 'autore_stanza_gia_intera';
    case AutorePostiEsauriti = 'autore_posti_esauriti';

    // ---- C: coerenza del singolo annuncio
    case TipologiaNonAmmessa = 'tipologia_non_ammessa';
    case StanzaMancante = 'stanza_mancante';
    case StanzaNonDellAppartamento = 'stanza_non_dell_appartamento';
    case PostoLettoInStanzaSingola = 'posto_letto_in_stanza_singola';
    case CoinquiliniNessunPostoLibero = 'coinquilini_nessun_posto_libero';
    case CoinquiliniOltreCapienza = 'coinquilini_oltre_capienza';

    // ---- I: integrità dell'appartamento rispetto agli annunci aperti
    case AppartamentoConAnnunciAperti = 'appartamento_con_annunci_aperti';
    case StanzaConAnnunciAperti = 'stanza_con_annunci_aperti';
    case PostiLettoSottoAnnunci = 'posti_letto_sotto_annunci';

    /**
     * La versione di questo codice per i limiti dell'autore (regola A4): la sovrapposizione tra
     * annunci dello stesso studente è lo stesso fatto di D1/D2, ma si dice in modo diverso.
     * I codici che non hanno una variante restano invariati.
     *
     * @return self
     */
    public function comeLimiteDellAutore(): self
    {
        return match ($this) {
            self::StanzaNonLibera => self::AutoreStanzaOccupata,
            self::StanzaGiaOfferta => self::AutoreStanzaGiaIntera,
            self::PostiLettoEsauriti => self::AutorePostiEsauriti,
            default => $this,
        };
    }
}
