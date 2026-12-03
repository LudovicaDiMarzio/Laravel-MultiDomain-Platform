<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Pagina iniziale del modulo RentRoom.
 */
class HomeController extends Controller
{
    /**
     * Mostra la home del modulo.
     * La pagina è pubblica: $utente vale null per un ospite, oppure è l'Utente
     * autenticato con il guard 'rentroom'.
     */
    public function index(): View
    {
        $utente = Auth::guard('rentroom')->user();

        return view('rentroom.index', compact('utente'));
    }
}
