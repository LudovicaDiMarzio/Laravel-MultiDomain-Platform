/**
 * Script del form di pubblicazione dell'offerta (rentroom/annunci/offerta.blade.php).
 * Rende il form "guidato": invece di lasciare scegliere e poi dare un errore, disabilita le scelte
 * che darebbero un conflitto con altri annunci attivi e ne spiega il motivo.
 * - "Cosa offri": disabilita le tipologie non possibili per l'appartamento scelto;
 * - "Stanza": compare solo per stanza e posto letto, con le sole stanze dell'appartamento scelto,
 *   disabilitando quelle non disponibili per la tipologia scelta.
 * I dati arrivano dal server nel tag <script data-disponibilita> (ScelteAlloggio::perProprietario()).
 * Il server ripete comunque tutti i controlli: lo script serve solo a rendere il form più comodo.
 */

const form = document.querySelector('[data-offerta-form]');

if (form) {
    const selectAppartamento = form.querySelector('[data-appartamento-select]');
    const campoStanza = form.querySelector('[data-stanza-campo]');
    const selectStanza = form.querySelector('[data-stanza-select]');
    const radioTipologie = Array.from(form.querySelectorAll('[data-tipologia]'));
    const elencoMotiviTipologie = form.querySelector('[data-motivi-tipologie]');
    const elencoMotiviStanze = form.querySelector('[data-motivi-stanze]');

    // { idAppartamento: { disponibile, tipologie: {...}, stanze: {...} } }
    const disponibilita = JSON.parse(form.querySelector('[data-disponibilita]').textContent);
    const urlMieiAnnunci = form.dataset.urlMiei;

    // Copia di tutte le stanze (di tutti gli appartamenti). Le <option> si ricreano a ogni cambio
    // invece di nasconderle, perché alcuni browser (Safari) ignorano "hidden" sulle <option>.
    const tutteLeStanze = Array.from(selectStanza.querySelectorAll('option[data-appartamento]')).map((opzione) => ({
        valore: opzione.value,
        appartamento: opzione.dataset.appartamento,
        testo: opzione.textContent.trim(),
    }));

    // Stanza scelta al momento: preselezionata dal server se il form è tornato con degli errori.
    let stanzaScelta = selectStanza.value;

    /**
     * Riempie un elenco con i motivi per cui delle scelte sono disabilitate.
     * Il testo si inserisce sempre con textContent/append di stringhe, mai come HTML: i titoli degli
     * annunci li scrivono gli utenti.
     *
     * @param {HTMLElement} elenco la <ul> da riempire
     * @param {Array<{titolo: string, conflitto: {messaggio: string, annunci: Array}}>} motivi
     */
    const scriviMotivi = (elenco, motivi) => {
        elenco.replaceChildren();

        motivi.forEach(({ titolo, conflitto }) => {
            const voce = document.createElement('li');
            const nome = document.createElement('strong');
            nome.textContent = `${titolo}: `;
            voce.append(nome, conflitto.messaggio);

            conflitto.annunci.forEach((annuncio) => {
                voce.append(' ');

                if (annuncio.proprio) {
                    // Annuncio del proprietario: il link porta a "I miei annunci" evidenziandolo.
                    const link = document.createElement('a');
                    link.href = `${urlMieiAnnunci}?evidenzia=${annuncio.id}#annuncio-${annuncio.id}`;
                    link.textContent = `Vai all'annuncio «${annuncio.titolo}»`;
                    voce.append(link);
                } else {
                    // Annuncio di uno studente: il proprietario non lo vede in "I miei annunci", si nomina e basta.
                    voce.append(`Annuncio «${annuncio.titolo}» di ${annuncio.autore}.`);
                }
            });

            elenco.append(voce);
        });

        elenco.hidden = motivi.length === 0;
    };

    /**
     * Ricalcola lo stato del form in base a appartamento e tipologia scelti.
     */
    const aggiorna = () => {
        // Cosa si può offrire sull'appartamento scelto (undefined se non ne è stato scelto uno).
        const dati = disponibilita[selectAppartamento.value];

        // 1) Cosa offri: disabilita le tipologie che darebbero un conflitto.
        const motiviTipologie = [];

        radioTipologie.forEach((radio) => {
            const conflitto = dati ? dati.tipologie[radio.value] : null;

            radio.disabled = Boolean(conflitto);
            radio.closest('.rr-choice').classList.toggle('rr-choice--disabled', Boolean(conflitto));

            if (conflitto) {
                motiviTipologie.push({ titolo: radio.dataset.etichetta, conflitto });
            }
        });

        // Se la tipologia scelta non è più possibile, si passa alla prima possibile.
        const scelta = radioTipologie.find((radio) => radio.checked);

        if (!scelta || scelta.disabled) {
            const primaPossibile = radioTipologie.find((radio) => !radio.disabled);
            radioTipologie.forEach((radio) => {
                radio.checked = radio === primaPossibile;
            });
        }

        scriviMotivi(elencoMotiviTipologie, motiviTipologie);

        // 2) Stanza: visibile solo per stanza e posto letto. Un campo disabilitato non viene inviato.
        const tipologia = radioTipologie.find((radio) => radio.checked)?.value;
        const serveStanza = tipologia === 'stanza' || tipologia === 'posto_letto';

        campoStanza.hidden = !serveStanza;
        selectStanza.disabled = !serveStanza;

        // Toglie tutte le stanze (tranne il segnaposto) e rimette quelle dell'appartamento scelto.
        selectStanza.querySelectorAll('option[data-appartamento]').forEach((opzione) => opzione.remove());

        const motiviStanze = [];

        tutteLeStanze
            .filter((stanza) => stanza.appartamento === selectAppartamento.value)
            .forEach((stanza) => {
                const conflitto = serveStanza && dati ? dati.stanze[stanza.valore]?.[tipologia] : null;

                const opzione = new Option(conflitto ? `${stanza.testo} (non disponibile)` : stanza.testo, stanza.valore);
                opzione.dataset.appartamento = stanza.appartamento;
                opzione.disabled = Boolean(conflitto);
                selectStanza.add(opzione);

                if (conflitto) {
                    motiviStanze.push({ titolo: stanza.testo, conflitto });
                }
            });

        // Ripristina la scelta se la stanza è ancora tra quelle proposte e disponibile, altrimenti torna al segnaposto.
        selectStanza.value = stanzaScelta;

        if (selectStanza.value !== stanzaScelta || selectStanza.selectedOptions[0]?.disabled) {
            selectStanza.value = '';
            stanzaScelta = '';
        }

        scriviMotivi(elencoMotiviStanze, serveStanza ? motiviStanze : []);
    };

    selectStanza.addEventListener('change', () => {
        stanzaScelta = selectStanza.value;
    });
    selectAppartamento.addEventListener('change', aggiorna);
    radioTipologie.forEach((radio) => radio.addEventListener('change', aggiorna));

    aggiorna();
}
