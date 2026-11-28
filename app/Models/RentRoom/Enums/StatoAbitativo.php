<?php

namespace App\Models\RentRoom\Enums;

enum StatoAbitativo: string
{
    case InCerca = 'in_cerca';
    case Inquilino = 'inquilino';
}