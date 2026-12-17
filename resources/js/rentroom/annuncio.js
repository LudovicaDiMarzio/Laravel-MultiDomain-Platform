/**
 * Script del form di pubblicazione dell'offerta (rentroom/annunci/offerta.blade.php):
 * - mostra il campo "Stanza" solo se si offre una stanza o un posto letto;
 * - nel campo "Stanza" propone solo le stanze dell'appartamento scelto.
 * Il server ripete comunque tutti i controlli: lo script serve solo a rendere il form più comodo.
 */

const form = document.querySelector('[data-offerta-form]');

if (form) {
    const selectAppartamento = form.querySelector('[data-appartamento-select]');
    const campoStanza = form.querySelector('[data-stanza-campo]');
    const selectStanza = form.querySelector('[data-stanza-select]');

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
     * Aggiorna la visibilità del campo stanza e l'elenco delle stanze proposte.
     */
    const aggiorna = () => {
        const tipologia = form.querySelector('[data-tipologia]:checked')?.value;
        const serveStanza = tipologia === 'stanza' || tipologia === 'posto_letto';

        // Un campo disabilitato non viene inviato e non blocca l'invio per "required".
        campoStanza.hidden = !serveStanza;
        selectStanza.disabled = !serveStanza;

        // Toglie tutte le stanze (tranne il segnaposto "Seleziona una stanza") e rimette quelle dell'appartamento scelto.
        selectStanza.querySelectorAll('option[data-appartamento]').forEach((opzione) => opzione.remove());

        tutteLeStanze
            .filter((stanza) => stanza.appartamento === selectAppartamento.value)
            .forEach((stanza) => {
                const opzione = new Option(stanza.testo, stanza.valore);
                opzione.dataset.appartamento = stanza.appartamento;
                selectStanza.add(opzione);
            });

        // Ripristina la scelta se la stanza è ancora tra quelle proposte, altrimenti torna al segnaposto.
        selectStanza.value = stanzaScelta;
        if (selectStanza.value !== stanzaScelta) {
            selectStanza.value = '';
            stanzaScelta = '';
        }
    };

    selectStanza.addEventListener('change', () => {
        stanzaScelta = selectStanza.value;
    });
    selectAppartamento.addEventListener('change', aggiorna);
    form.querySelectorAll('[data-tipologia]').forEach((radio) => radio.addEventListener('change', aggiorna));

    aggiorna();
}
