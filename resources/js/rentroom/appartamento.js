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

    /**
     * Le righe delle stanze presenti ora nella pagina.
     *
     * @returns {NodeListOf<Element>}
     */
    const righe = () => listaStanze.querySelectorAll('[data-stanza-riga]');

    /**
     * Disattiva i pulsanti "Rimuovi" quando non servono: se resta una sola stanza (un appartamento ne ha
     * almeno una; la spiegazione è nel testo sotto il titolo della sezione) e per le stanze che il server ha
     * segnato con data-bloccata perché hanno annunci aperti. Va richiamata a ogni modifica delle righe.
     *
     * @returns {void}
     */
    const aggiornaPulsantiRimuovi = () => {
        const unaSola = righe().length <= 1;

        listaStanze.querySelectorAll('[data-rimuovi-stanza]').forEach((bottone) => {
            bottone.disabled = unaSola || bottone.hasAttribute('data-bloccata');
        });
    };

    /**
     * Il primo numero N per cui nessuna stanza si chiama già "Camera N". Calcolato sui nomi presenti nei
     * campi (anche quelli modificati a mano), così il nome proposto non ripete mai uno già usato.
     *
     * @returns {number}
     */
    const primoNumeroCameraLibero = () => {
        const nomi = new Set(
            Array.from(listaStanze.querySelectorAll('input[name$="[nome]"]'))
                .map((campo) => campo.value.trim().toLowerCase())
        );

        let numero = 1;
        while (nomi.has(`camera ${numero}`)) {
            numero++;
        }

        return numero;
    };

    btnAggiungiStanza.addEventListener('click', () => {
        // Sostituisce i segnaposto nel template HTML con l'indice progressivo e il nome proposto
        const html = templateStanza.innerHTML
            .replaceAll('__INDEX__', String(prossimoIndice))
            .replaceAll('__NUM__', String(primoNumeroCameraLibero()));

        listaStanze.insertAdjacentHTML('beforeend', html);
        prossimoIndice++;
        aggiornaPulsantiRimuovi();
    });

    // Event delegation per il pulsante "Rimuovi" su tutte le righe (esistenti e nuove).
    // Un pulsante disattivato di solito non genera il clic; il controllo è una difesa in più.
    listaStanze.addEventListener('click', (evento) => {
        const btnRimuovi = evento.target.closest('[data-rimuovi-stanza]');

        if (!btnRimuovi || btnRimuovi.disabled) {
            return;
        }

        btnRimuovi.closest('[data-stanza-riga]').remove();
        aggiornaPulsantiRimuovi();
    });

    aggiornaPulsantiRimuovi();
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
