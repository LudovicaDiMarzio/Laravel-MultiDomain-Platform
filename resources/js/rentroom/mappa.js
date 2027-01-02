/**
 * Mappe di RentRoom (Leaflet con le mappe di OpenStreetMap).
 *
 * Due modalità:
 * - "selezione": nel form dell'appartamento chi pubblica mette un segnaposto sulla mappa e le coordinate
 *   finiscono nei due campi nascosti del form;
 * - "vista": nel dettaglio di un annuncio si mostra, in sola lettura, dov'è l'appartamento.
 * Un'eventuale mappa del catalogo (più appartamenti) si aggiungerebbe qui, riusando le costanti e la
 * configurazione dei tile.
 *
 * Non va incluso a mano nelle pagine: lo carica layout.js solo quando nella pagina c'è un elemento
 * [data-mappa-selezione] (vedi il componente rentroom/campo-posizione) oppure [data-mappa-vista].
 */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import iconaUrl from 'leaflet/dist/images/marker-icon.png';
import iconaRetinaUrl from 'leaflet/dist/images/marker-icon-2x.png';
import ombraUrl from 'leaflet/dist/images/marker-shadow.png';

// Con Vite Leaflet non trova da solo le immagini del segnaposto (calcola il percorso dal CSS e sbaglia):
// gli indichiamo noi i file, che Vite copia nella build.
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconUrl: iconaUrl,
    iconRetinaUrl: iconaRetinaUrl,
    shadowUrl: ombraUrl,
});

/** Punto su cui si apre la mappa quando non c'è ancora un pin: L'Aquila, con i tre poli nella vista. */
const CENTRO_CITTA = [42.352, 13.378];
const ZOOM_CITTA = 13;

/** Zoom con cui si apre la mappa quando c'è già un pin (modifica, o form tornato per un errore). */
const ZOOM_PIN = 16;

/** Mappe di OpenStreetMap: sono gratuite, ma vanno citate e non reggono un traffico elevato. */
const URL_TILE = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const ATTRIBUZIONE = '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

/** Cifre decimali salvate nel database (colonne decimal(10,7)). */
const DECIMALI_DB = 7;

/** Cifre decimali mostrate all'utente (circa un metro). */
const DECIMALI_VISTA = 5;

/**
 * Aggiunge alla mappa lo sfondo di OpenStreetMap (con l'attribuzione richiesta).
 *
 * @param {L.Map} mappa
 * @returns {void}
 */
const aggiungiSfondo = (mappa) => {
    L.tileLayer(URL_TILE, { maxZoom: 19, attribution: ATTRIBUZIONE }).addTo(mappa);
};

/**
 * Legge due numeri da due campi; restituisce null se uno dei due manca o non è un numero.
 *
 * @param {HTMLInputElement} campoLat
 * @param {HTMLInputElement} campoLng
 * @returns {[number, number]|null}
 */
const leggiPosizione = (campoLat, campoLng) => {
    if (campoLat.value.trim() === '' || campoLng.value.trim() === '') {
        return null;
    }

    const lat = Number(campoLat.value);
    const lng = Number(campoLng.value);

    return Number.isFinite(lat) && Number.isFinite(lng) ? [lat, lng] : null;
};

/**
 * Trasforma un contenitore [data-mappa-selezione] in una mappa su cui scegliere la posizione.
 *
 * Il contenitore deve avere dentro: l'area della mappa [data-mappa-area], i due campi nascosti
 * [data-mappa-lat] e [data-mappa-lng] ed il paragrafo [data-mappa-stato] che riassume la scelta.
 * Il pin si mette con un clic (o con Invio, al centro della mappa, per chi usa la tastiera) e si
 * corregge trascinandolo.
 *
 * @param {HTMLElement} contenitore
 * @returns {L.Map|null} la mappa creata, o null se mancano le parti necessarie
 */
export const creaMappaSelezione = (contenitore) => {
    const area = contenitore.querySelector('[data-mappa-area]');
    const campoLat = contenitore.querySelector('[data-mappa-lat]');
    const campoLng = contenitore.querySelector('[data-mappa-lng]');
    const stato = contenitore.querySelector('[data-mappa-stato]');

    if (!area || !campoLat || !campoLng) {
        return null;
    }

    const iniziale = leggiPosizione(campoLat, campoLng);
    const mappa = L.map(area, {
        center: iniziale ?? CENTRO_CITTA,
        zoom: iniziale ? ZOOM_PIN : ZOOM_CITTA,
    });

    aggiungiSfondo(mappa);

    /** @type {L.Marker|null} */
    let pin = null;

    /**
     * Copia la posizione del pin nei campi del form e aggiorna il riepilogo sotto la mappa.
     *
     * @param {L.LatLng} punto
     * @returns {void}
     */
    const registra = (punto) => {
        campoLat.value = punto.lat.toFixed(DECIMALI_DB);
        campoLng.value = punto.lng.toFixed(DECIMALI_DB);

        if (stato) {
            stato.textContent = `Posizione scelta: ${punto.lat.toFixed(DECIMALI_VISTA)}, ${punto.lng.toFixed(DECIMALI_VISTA)}`;
        }
    };

    /**
     * Mette il pin nel punto dato (lo crea la prima volta) e registra la posizione.
     *
     * @param {L.LatLng|[number, number]} punto
     * @returns {void}
     */
    const posiziona = (punto) => {
        const posizione = L.latLng(punto);

        if (pin) {
            pin.setLatLng(posizione);
        } else {
            pin = L.marker(posizione, {
                draggable: true,
                title: "Posizione dell'appartamento",
                alt: "Posizione dell'appartamento",
            }).addTo(mappa);

            pin.on('dragend', () => registra(pin.getLatLng()));
        }

        registra(posizione);
    };

    if (iniziale) {
        // Pin già scelto (modifica o form tornato per un errore): si mostra senza toccare i campi.
        posiziona(iniziale);
    }

    mappa.on('click', (evento) => posiziona(evento.latlng));

    // Tastiera: Leaflet muove la mappa con le frecce, qui Invio mette il pin al centro della vista.
    // Se il focus è sul pin, Invio spetta a Leaflet, quindi si agisce solo con il focus sulla mappa.
    area.addEventListener('keydown', (evento) => {
        if (evento.key === 'Enter' && evento.target === area) {
            evento.preventDefault();
            posiziona(mappa.getCenter());
        }
    });

    return mappa;
};

/**
 * Trasforma un elemento [data-mappa-vista] in una mappa di sola lettura con il segnaposto dell'appartamento.
 *
 * L'elemento porta le coordinate negli attributi data-lat e data-lng. La rotellina del mouse non cambia lo
 * zoom: in una pagina che si scorre, una mappa che lo ruba mentre si scorre dà solo fastidio (i pulsanti + e -
 * e il doppio clic funzionano).
 *
 * @param {HTMLElement} area
 * @returns {L.Map|null} la mappa creata, o null se mancano le coordinate
 */
export const creaMappaVista = (area) => {
    const { lat, lng } = area.dataset;

    if (!lat || !lng || !Number.isFinite(Number(lat)) || !Number.isFinite(Number(lng))) {
        return null;
    }

    const posizione = [Number(lat), Number(lng)];
    const mappa = L.map(area, { center: posizione, zoom: ZOOM_PIN, scrollWheelZoom: false });

    aggiungiSfondo(mappa);

    // interactive/keyboard false: il segnaposto è solo un disegno, non deve prendere il focus né reagire ai clic.
    L.marker(posizione, { interactive: false, keyboard: false }).addTo(mappa);

    return mappa;
};

// Il modulo viene caricato quando la pagina è già pronta: si inizializzano subito tutte le mappe presenti.
document.querySelectorAll('[data-mappa-selezione]').forEach(creaMappaSelezione);
document.querySelectorAll('[data-mappa-vista]').forEach(creaMappaVista);
