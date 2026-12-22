<?php

namespace App\View\Components\RentRoom;

use App\Models\RentRoom\Annuncio;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Testo della disponibilità di un annuncio, per card e liste: "Disponibile ora" oppure
 * "Libero a partire da ...". È un testo per l'interfaccia, per questo non sta nel Model.
 * Uso nelle viste: <x-rentroom.disponibilita-annuncio :annuncio="$annuncio" />
 */
class DisponibilitaAnnuncio extends Component
{
    /**
     * @param Annuncio $annuncio
     */
    public function __construct(public Annuncio $annuncio)
    {
    }

    /**
     * Il testo da mostrare. Le proprietà e i metodi pubblici di un componente sono disponibili nella vista.
     * 
     * @return string
     */
    public function testo(): string
    {
        // Grazie al cast 'disponibile_dal' è un oggetto Carbon, oppure null.
        $dal = $this->annuncio->disponibile_dal;

        // Se è null, già passata o oggi, il testo è "Disponibile ora"; lte = less than or equal.
        if ($dal === null || $dal->lte(today())) {
            return 'Disponibile ora';
        }

        // locale('it') serve perché la lingua di default dell'applicazione è l'inglese
        // copy() lavora su una copia per non modificare l'oggetto che l'oggetto che appartiene al Model.
        return 'Libero a partire da ' . $dal->copy()->locale('it')->translatedFormat('F Y');
    }

    /**
     * @return View
     */
    public function render(): View
    {
        return view('components.rentroom.disponibilita-annuncio');
    }
}