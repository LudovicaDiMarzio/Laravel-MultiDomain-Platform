{{-- Pop-up "Pubblica un annuncio" per studenti e ospiti: scelta tra i tre tipi di annuncio.
     È un elemento <dialog> nativo, incluso una sola volta nel layout: si apre con qualunque
     elemento che abbia l'attributo data-apri-pubblica (vedi resources/js/rentroom/modale.js).
     Ai proprietari non serve: per loro il pulsante porta direttamente al form dell'offerta. --}}
@use('App\Models\RentRoom\Enums\TipoAnnuncio')

<dialog class="rr-modal" aria-labelledby="modale-pubblica-titolo" data-modale-pubblica>
    <div class="rr-modal__box">

        <header class="rr-modal__box">
            <h2 id="modale-pubblica-titolo">Pubblica un annuncio</h2>
            <button type="button" class="rr-modal__close" data-chiudi-modale aria-label="Chiudi">
                <i class="bx bx-x"></i>
            </button>
        </header>

        <div class="rr-modal__cols">

            {{-- ---------- Colonna 1: chi cerca casa ---------- --}}
            <section class="rr-modal__col">
                <h3 class="rr-modal__question">Sei uno studente che cerca casa?</h3>

                <a href="{{ route('rentroom.annunci.studente.create', TipoAnnuncio::RicercaAlloggio->slug()) }}"
                   class="rr-btn rr-btn--primary">
                    Pubblica un annuncio <strong>Cercasi</strong>
                </a>

                <p class="rr-modal__text">
                    Il tuo annuncio apparirà nell'apposita bacheca e potrai essere notato e contattato 
                    da altri studenti o dai proprietari che cercano affittuari.
                </p>

                {{-- La bacheca potrebbe non esistere ancora: in quel caso il testo non è cliccabile --}}
                @if (Route::has('rentroom.bacheche.cercasi'))
                    <a href="{{ route('rentroom.bacheche.cercasi') }}" class="rr-modal__link">Vedi bacheca Cercasi</a>
                @else
                    <span class="rr-modal__link rr-modal__link--disabled">Vedi bacheca Cercasi</span>
                @endif
            </section>

            {{-- ---------- Colonna 2: chi ha già un alloggio ---------- --}}
            <section class="rr-modal__col">
                <h3 class="rr-modal__question">Sei uno studente che cerca un coinquilino?</h3>

                <a href="{{ route('rentroom.annunci.studente.create', TipoAnnuncio::RicercaCoinquilino->slug()) }}"
                   class="rr-btn rr-btn--primary">
                    Pubblica un annuncio <strong>Cercasi coinquilino</strong>
                </a>

                <p class="rr-modal__question rr-modal__question--or">
                    Oppure sei uno studente che sta per abbandonare un alloggio e cerchi qualcuno che subentri al posto tuo?
                </p>

                <a href="{{ route('rentroom.annunci.studente.create', TipoAnnuncio::Subentro->slug()) }}"
                   class="rr-btn rr-btn--primary">
                    Pubblica un annuncio <strong>Subentro</strong>
                </a>

                <p class="rr-modal__text">
                    Il tuo annuncio apparirà nell'apposita bacheca e potrai essere notato e contattato da chi cerca casa.
                </p>

                @if (Route::has('rentroom.bacheche.affittasi'))
                    <a href="{{ route('rentroom.bacheche.affittasi') }}" class="rr-modal__link">Vedi bacheca Affittasi</a>
                @else
                    <span class="rr-modal__link rr-modal__link--disabled">Vedi bacheca Affittasi</span>
                @endif

                <p class="rr-modal__note">
                    <i class="bx bx-info-circle"></i>
                    <span><strong>Nota:</strong> il tuo annuncio avrà bisogno dell'approvazione del proprietario per poter essere pubblicato.</span>
                </p>
            </section>
        </div>

        {{-- Per gli ospiti le pagine dei form richiedono l'accesso --}}
        @guest('rentroom')
            <p class="rr-modal__guest">Per pubblicare serve un account studente: se non hai ancora fatto l'accesso ti verrà chiesto.</p>
        @endguest
    </div>
</dialog>