/**
 * Script del pop-up "Pubblica un annuncio" (components/rentroom/modale-pubblica.blade.php).
 * Il pop-up è un elemento <dialog> nativo: showModal() lo apre sopra la pagina, oscura lo sfondo,
 * blocca i clic sul resto e lo chiude con il tasto Esc senza bisogno di altro codice.
 */
const dialog = document.querySelector('[data-modale-pubblica]');

if (dialog) {
    // Qualunque elemento con data-apri-pubblica apre il pop-up (pulsante della home, della navbar...).
    document.querySelectorAll('[data-apri-pubblica]').forEach((pulsante) => {
        pulsante.addEventListener('click', () => dialog.showModal());
    });

    // Pulsante "x" in alto a destra.
    dialog.querySelectorAll('[data-chiudi-modale]').forEach((pulsante) => {
        pulsante.addEventListener('click', () => dialog.close());
    });

    // Clic sullo sfondo scuro: il <dialog> non ha padding, quindi un clic fuori dal riquadro
    // interno ha come bersaglio il <dialog> stesso (e non un suo elemento).
    dialog.addEventListener('click', (evento) => {
        if (evento.target === dialog) {
            dialog.close();
        }
    });
}
