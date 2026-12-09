/**
 * Script della home di RentRoom.
 *
 * Carosello: la riga delle card è un contenitore che scorre in orizzontale; le due frecce
 * lo fanno scorrere di quasi la sua larghezza. Ogni carosello è marcato con data-carosello,
 * la riga con data-carosello-track e le frecce con data-direzione (-1 indietro, 1 avanti).
 */
document.querySelectorAll('[data-carosello]').forEach((carosello) => {
    const riga = carosello.querySelector('[data-carosello-track]');

    carosello.querySelectorAll('[data-direzione]').forEach((freccia) => {
        freccia.addEventListener('click', () => {
            const direzione = Number(freccia.dataset.direzione);
            riga.scrollBy({ left: direzione * riga.clientWidth * 0.8, behavior: 'smooth' });
        });
    });
});