{{-- Riquadro di conferma (e di semplice avviso) al posto di confirm() e alert() del browser.
     Incluso una sola volta nel layout; lo gestisce resources/js/rentroom/conferma.js.
     Si usa in due modi:
     1) su un form: <form data-conferma="testo" data-conferma-titolo="..." data-conferma-etichetta="..." data-conferma-pericolo>
        il form viene inviato solo se l'utente conferma;
     2) da JavaScript: await window.rrConferma({ titolo, testo, conferma, mostraAnnulla, pericolo }) --}}
<dialog class="rr-modal rr-modal--conferma" aria-labelledby="conferma-titolo" data-conferma-dialog>
    <div class="rr-modal__box">
        <h2 id="conferma-titolo" class="rr-conferma__titolo" data-conferma-titolo></h2>
        <p class="rr-conferma__testo" data-conferma-testo></p>

        {{-- method="dialog": i pulsanti chiudono il riquadro e il loro "value" diventa dialog.returnValue --}}
        <form method="dialog" class="rr-conferma__azioni">
            <button type="submit" value="ok" class="rr-btn rr-btn--primary" data-conferma-ok>Conferma</button>
            <button type="submit" value="annulla" class="rr-btn" data-conferma-annulla>Annulla</button>
        </form>
    </div>
</dialog>
