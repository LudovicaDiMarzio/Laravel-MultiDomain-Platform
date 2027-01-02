<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\PoloUniversitario;
use App\Models\RentRoom\Utente;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Pagina iniziale del modulo RentRoom.
 */
class HomeController extends Controller
{
    /**
     * Mostra la home del modulo.
     * La pagina è pubblica e cambia in base a chi la visualizza: 
     * - ospite: gli alloggi che si liberano a breve;
     * - studente: le offerte recenti (se possibile personalizzate in base al polo di riferimento);
     * - proprietario: gli annunci recenti di chi cerca casa.
     * $utente vale null per un ospite, oppure è l'Utente
     * autenticato con il guard 'rentroom'.
     * 
     * @return View
     */
    public function index(): View
    {
        /** @var Utente|null $utente */
        $utente = Auth::guard('rentroom')->user();

        if ($utente?->isProprietario()) {
            return view('rentroom.index', [
                'utente' => $utente,
                'ricerche' => Annuncio::attivi()->ricerche()
                    ->with(['autore', 'poloPreferito']) // la card mostrerà chi cerca e vicino a quale polo
                    ->latest()
                    ->limit(10)
                    ->get(),
            ]);
        }

        // Ospiti e studenti vedono la barra di ricerca, che ha bisogno dei poli universitari
        // e delle zone da suggerire nel campo "Dove".
        $dati = [
            'utente' => $utente, // la vista lo userà per distinguere tra ospite e studente
            'poli' => PoloUniversitario::orderBy('nome')->get(),
            'zone' => Appartamento::zoneNelCatalogo(),
        ];

        if ($utente === null) {
            // "Alloggi disponibili a breve": quelli già liberi (senza data o con data già passata) e quelli che
            // si liberano entro 3 mesi. Prima quelli già liberi, poi gli altri per data di disponibilità.
            // "disponibile_dal IS NON NULL" vale 0 per chi non ha una data e 1 per gli altri: così quelli liberi
            // subito vengono per primi. A parità, i più recenti(latest).
            $dati['inArrivo'] = Annuncio::attivi()->conAlloggio()
                ->with('appartamento.stanze')
                ->disponibileEntro(Annuncio::DISPONIBILITA_FILTRI['3_mesi'])
                ->orderByRaw('disponibile_dal IS NOT NULL')
                ->orderBy('disponibile_dal')
                ->latest()
                ->limit(4)
                ->get();
        } else {
            // "Offerte che possono interessarti": per ora le più recenti. Quando faremo la 
            // ricerca per distanza potranno essere quelle vicine al polo desiderato dell'utente.
            $dati['consigliate'] = Annuncio::attivi()->conAlloggio()
                ->with('appartamento.stanze')
                ->latest()
                ->limit(4)
                ->get();
        }

        return view('rentroom.index', $dati);
    }
}
