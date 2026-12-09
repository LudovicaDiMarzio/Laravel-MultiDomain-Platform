/**
 * Script del layout di RentRoom.
 *
 * I menu a tendina sono elementi <details>, che si aprono e chiudono al clic sul titolo
 * ma non si chiudono da soli quando si clicca altrove: lo facciamo qui.
 */
document.addEventListener('click', (evento) => {
    document.querySelectorAll('.rr-dropdown[open]').forEach((menu) => {
        // Se il clic è avvenuto fuori da questo menu, lo chiude.
        if (!menu.contains(evento.target)) {
            menu.removeAttribute('open');
        }
    });
});