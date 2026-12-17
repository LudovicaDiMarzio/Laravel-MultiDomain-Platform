<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use App\Models\RentRoom\Annuncio;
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
     */
    public function index(): View
    {
        /** @var Utente|null $utente */
        $utente = Auth::guard('rentroom')->user();

        if ($utente?->isProprietario()) {
            return view('rentroom.index', [
                'utente' => $utente,
                'ricerche' => Annuncio::visibili()->ricerche()
                    ->with('autore')
                    ->latest()
                    ->limit(8)
                    ->get(),
            ]);
        }

        // Ospiti e studenti vedono la barra di ricerca, che ha bisogno dei poli universitari.
        $dati = [
            'utente' => $utente, // la vista lo userà per distinguere tra ospite e studente
            'poli' => PoloUniversitario::orderBy('nome')->get(),
        ];

        if ($utente === null) {
            // "Alloggi che si liberano a breve": i primi che diventeranno disponibili da oggi in poi.
            $dati['inArrivo'] = Annuncio::visibili()->conAlloggio()
                ->with('appartamento.stanze')
                ->whereDate('disponibile_dal', '>=', today()) //TODO: la data di disponibilitàpuò essere precedente a oggi!!!
                ->orderBy('disponibile_dal')
                ->limit(4)
                ->get();
        } else {
            // "Offerte che possono interessarti": per ora le più recenti. Quando faremo la 
            // ricerca per distanza potranno essere quelle vicine al polo desiderato dell'utente.
            $dati['consigliate'] = Annuncio::visibili()->conAlloggio()
                ->with('appartamento.stanze')
                ->latest()
                ->limit(4)
                ->get();
        }

        return view('rentroom.index', $dati);
    }
}
