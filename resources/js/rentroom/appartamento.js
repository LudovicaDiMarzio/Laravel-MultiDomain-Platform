/**
 * Script per la gestione degli appartamenti di RentRoom:
 * - aggiunta e rimozione dinamica delle righe delle stanze nel form;
 * - copia rapida del codice appartamento negli appunti dall'elenco.
 */

// Gestione dinamica delle stanze nel form (create / edit)
const listaStanze = document.querySelector('[data-stanze-lista]');
const templateStanza = document.querySelector('[data-stanza-template]');
const btnAggiungiStanza = document.querySelector('[data-aggiungi-stanza]');

if (listaStanze && templateStanza && btnAggiungiStanza) {
    let prossimoIndice = Number(listaStanze.dataset.prossimoIndice || 1);

    btnAggiungiStanza.addEventListener('click', () => {
        const numeroCamera = listaStanze.querySelectorAll('[data-stanza-riga]').length + 1;

        // Sostituisce i segnaposto nel template HTML con l'indice progressivo
        const html = templateStanza.innerHTML
            .replaceAll('__INDEX__', String(prossimoIndice))
            .replaceAll('__NUM__', String(numeroCamera));

        listaStanze.insertAdjacentHTML('beforeend', html);
        prossimoIndice++;
    });

    // Event delegation per il pulsante "Rimuovi" su tutte le righe (esistenti e nuove)
    listaStanze.addEventListener('click', (evento) => {
        const btnRimuovi = evento.target.closest('[data-rimuovi-stanza]');
        if (!btnRimuovi) {
            return;
        }

        if (listaStanze.querySelectorAll('[data-stanza-riga]').length <= 1) {
            // Avviso con il solo pulsante di conferma (nessun "Annulla")
            window.rrConferma({
                titolo: 'Non puoi rimuovere questa stanza',
                testo: 'Un appartamento deve avere almeno una stanza.',
                conferma: 'Ho capito',
                mostraAnnulla: false, //TODO: NON FUNZIONA...ANNULLA SI VEDE LO STESSO
            });
            return;
        }

        btnRimuovi.closest('[data-stanza-riga]').remove();
    });
}

// Copia negli appunti del codice appartamento (index)
document.querySelectorAll('[data-copia-codice]').forEach((bottone) => {
    bottone.addEventListener('click', async () => {
        const codice = bottone.dataset.copiaCodice;
        const testoOriginale = bottone.textContent;

        try {
            await navigator.clipboard.writeText(codice);
            bottone.textContent = 'Copiato!';
            setTimeout(() => {
                bottone.textContent = testoOriginale;
            }, 1500);
        } catch {
            // Fallback se il browser blocca gli appunti in contesti non HTTPS
            prompt('Copia il codice appartamento:', codice);
        }
    });
});

// Apertura/chiusura del testo informativo sul codice appartamento
document.querySelectorAll('[data-toggle-info]').forEach((bottone) => {
    bottone.addEventListener('click', () => {
        const target = document.getElementById(bottone.dataset.toggleInfo);
        if (!target) {
            return;
        }

        const aperto = !target.hidden;
        target.hidden = aperto;
        bottone.setAttribute('aria-expanded', String(!aperto));
    });
});