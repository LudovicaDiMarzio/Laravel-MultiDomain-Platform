/**
 * Riquadro di conferma di RentRoom (components/rentroom/dialog-conferma.blade.php).
 * Sostituisce confirm() e alert() del browser con un <dialog> in tinta con il sito.
 *
 * Due modi d'uso:
 * 1) Dichiarativo: su un <form> si aggiungono gli attributi data-conferma (testo), e facoltativamente
 *    data-conferma-titolo, data-conferma-etichetta (testo del pulsante) e data-conferma-pericolo
 *    (pulsante rosso). All'invio compare il riquadro e il form parte solo se si conferma.
 * 2) Da JavaScript: window.rrConferma({...}) restituisce una Promise che vale true se si conferma.
 */
const dialog = document.querySelector('[data-conferma-dialog]');

if (dialog) {
    const elTitolo = dialog.querySelector('[data-conferma-titolo]');
    const elTesto = dialog.querySelector('[data-conferma-testo]');
    const btnOk = dialog.querySelector('[data-conferma-ok]');
    const btnAnnulla = dialog.querySelector('[data-conferma-annulla]');

    /**
     * Mostra il riquadro.
     *
     * @param {object} [opzioni]
     * @param {string} [opzioni.titolo] titolo del riquadro
     * @param {string} [opzioni.testo] spiegazione sotto il titolo
     * @param {string} [opzioni.conferma] testo del pulsante di conferma
     * @param {string} [opzioni.annulla] testo del pulsante di annullamento
     * @param {boolean} [opzioni.mostraAnnulla] false per un semplice avviso, con il solo pulsante di conferma
     * @param {boolean} [opzioni.pericolo] true per un pulsante di conferma rosso (azioni distruttive)
     * @returns {Promise<boolean>} true se l'utente conferma; false se annulla, preme Esc o clicca fuori
     */
    window.rrConferma = ({
        titolo = 'Confermi?',
        testo = '',
        conferma = 'Conferma',
        annulla = 'Annulla',
        mostraAnnulla = true,
        pericolo = false,
    } = {}) => new Promise((resolve) => {
        elTitolo.textContent = titolo;
        elTesto.textContent = testo;
        btnOk.textContent = conferma;
        btnAnnulla.textContent = annulla;
        btnAnnulla.hidden = !mostraAnnulla;

        btnOk.classList.toggle('rr-btn--primary', !pericolo);
        btnOk.classList.toggle('rr-btn--danger-solid', pericolo);

        // returnValue contiene il "value" del pulsante premuto; con Esc o clic fuori resta vuoto.
        dialog.returnValue = '';
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'ok'), { once: true });
        dialog.showModal();
    });

    // Clic sullo sfondo scuro: chiude il riquadro, cioè annulla.
    dialog.addEventListener('click', (evento) => {
        if (evento.target === dialog) {
            dialog.close();
        }
    });

    // Intercetta l'invio dei form con data-conferma (event delegation: vale anche per form creati dopo).
    document.addEventListener('submit', async (evento) => {
        const form = evento.target;

        if (!(form instanceof HTMLFormElement) || !form.dataset.conferma) {
            return;
        }

        evento.preventDefault();

        const confermato = await window.rrConferma({
            titolo: form.dataset.confermaTitolo,
            testo: form.dataset.conferma,
            conferma: form.dataset.confermaEtichetta,
            pericolo: 'confermaPericolo' in form.dataset,
        });

        // form.submit() non riattiva l'evento "submit": non si rientra in questo codice.
        if (confermato) {
            form.submit();
        }
    });
}
