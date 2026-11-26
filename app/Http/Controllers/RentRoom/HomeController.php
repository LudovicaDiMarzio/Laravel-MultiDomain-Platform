<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        return view('rentroom.index');
    }
}
