<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        // TODO §6.13 : remplacer par les prochains évènements à venir
        return view('home', ['events' => collect()]);
    }
}
