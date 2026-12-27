<?php

namespace App\Services\RentRoom;

/**
 * Oggetto-valore. 
 * Codice che identifica la regola di business violata. Il valore (stringa) è anche la chiave del testo
 * nel file lang/it/rentroom.php (sezione "violazioni"): ogni caso dell'enum deve avere il suo testo.
 * I casi sono raggruppati per famiglia di regole: D, A, C, I (vedi il documento delle regole).
 */
enum CodiceViolazione: string
{
    // ---- D: disponibilità dell'alloggio (annunci attivi di chiunque sullo stesso appartamento)
    // D1: non sovrapposizione tra unità 
    case AppartamentoGiaOfferto = 'appartamento_gia_offerto'; 
    case AppartamentoNonLibero = 'appartamento_non_libero'; 
    case StanzaNonLibera = 'stanza_non_libera';
    case StanzaGiaOfferta = 'stanza_gia_offerta';
    // D2: capienza dei posti letto
    case PostiLettoEsauriti = 'posti_letto_esauriti';

    // ---- A: limiti dell'autore (annunci aperti dello stesso studente)
    // A1: un solo Cercasi alloggio e un solo Subentro
    case CercasiGiaAperto = 'cercasi_gia_aperto';
    case SubentroGiaAperto = 'subentro_gia_aperto';
    // A2: tipi di annuncio incompatibili
    case TipiIncompatibili = 'tipi_incompatibili';
    // A3: i Cercasi coinquilino riguardano lo stesso appartamento
    case AltroAppartamento = 'altro_appartamento';
    // A4: D1/D2 applicate agli annunci dello stesso studente: stesso fatto, testo diverso
    case AutoreStanzaOccupata = 'autore_stanza_occupata';
    case AutoreStanzaGiaIntera = 'autore_stanza_gia_intera';
    case AutorePostiEsauriti = 'autore_posti_esauriti';

    // ---- C: coerenza del singolo annuncio
    // C1: tipologie ammesse per tipo di annuncio
    case TipologiaNonAmmessa = 'tipologia_non_ammessa';
    // C2: stanza coerente con l'appartamento
    case StanzaMancante = 'stanza_mancante';
    case StanzaNonDellAppartamento = 'stanza_non_dell_appartamento';
    // C3: posto letto solo in una stanza condivisa
    case PostoLettoInStanzaSingola = 'posto_letto_in_stanza_singola';
    // C4: l'appartamento di un'offerta è del proprietario che pubblica
    case AppartamentoNonDelProprietario = 'appartamento_non_del_proprietario';
    // C5: coinquilini presenti coerenti con i posti letto
    case CoinquiliniNessunPostoLibero = 'coinquilini_nessun_posto_libero';
    case CoinquiliniOltreCapienza = 'coinquilini_oltre_capienza';

    // ---- P: ciclo di vita (lo stato dell'annuncio non è più quello su cui si era deciso)
    case StatoCambiato = 'stato_cambiato';

    // ---- I: integrità dell'appartamento rispetto agli annunci aperti
    // I1: un appartamento con annunci aperti non si elimina
    case AppartamentoConAnnunciAperti = 'appartamento_con_annunci_aperti';
    // I2: una stanza con annunci aperti non si rimuove
    case StanzaConAnnunciAperti = 'stanza_con_annunci_aperti';
    // I3: i posti letto non scendono sotto gli annunci per posto letto aperti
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

    /**
     * Il campo del form di pubblicazione a cui si riferisce la regola, per mostrare l'errore sotto
     * quel campo. Restituisce null per le regole che riguardano altri annunci (D e A) o lo stato
     * dell'annuncio (P): non c'è un campo da correggere e il testo va nel banner in alto.
     * Le regole I non passano da qui: riguardano il form dell'appartamento, non quello degli annunci.
     *
     * @return string|null
     */
    public function campo(): ?string
    {
        return match ($this) {
            self::TipologiaNonAmmessa => 'tipologia',
            self::StanzaMancante,
            self::StanzaNonDellAppartamento,
            self::PostoLettoInStanzaSingola => 'stanza_id',
            self::AppartamentoNonDelProprietario => 'appartamento_id',
            self::CoinquiliniNessunPostoLibero,
            self::CoinquiliniOltreCapienza => 'coinquilini_presenti',
            default => null,
        };
    }
}
