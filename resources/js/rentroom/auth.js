/**
 * Script delle pagine di autenticazione di RentRoom.
 *
 * Mostra o nasconde la password quando si clicca sull'icona a forma di occhio.
 * Vale per ogni icona con classe "toggle-password": serve quindi anche alla
 * registrazione, che avrà due campi password.
 */
document.querySelectorAll('.toggle-password').forEach((icona) => {
    icona.addEventListener('click', () => {
        // Per convenzione del markup, l'input è l'elemento che precede l'icona.
        const input = icona.previousElementSibling;
        if (!input || input.tagName !== 'INPUT') return;

        const eraNascosta = input.type === 'password';
        input.type = eraNascosta ? 'text' : 'password';

        // Occhio aperto = password nascosta; occhio barrato = password visibile.
        icona.classList.toggle('bx-show', !eraNascosta);
        icona.classList.toggle('bx-hide', eraNascosta);
    });
});