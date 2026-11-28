<?php

namespace App\Models\RentRoom\Enums;

enum RuoloUtente: string
{
    case Studente = 'studente';
    case Proprietario = 'proprietario';
}