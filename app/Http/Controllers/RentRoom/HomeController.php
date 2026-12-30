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
                    ->with('autore')
                    ->latest()
                    ->limit(8)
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
            // "Alloggi che si liberano a breve": i primi che diventeranno disponibili da oggi in poi.
            // La scadenza e la data si confrontano con la colonna (usiamo gli indici).
            // TODO: gli annunci già disponibili (disponibile_dal passata o vuota) non compaiono qui: decidere se
            // mostrarli come "disponibili subito" in una sezione a parte.
            $dati['inArrivo'] = Annuncio::attivi()->conAlloggio()
                ->with('appartamento.stanze')
                ->where('disponibile_dal', '>=', today()->toDateString()) //TODO: la data di disponibilità può essere precedente a oggi!!!
                ->orderBy('disponibile_dal')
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
