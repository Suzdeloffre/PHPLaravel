<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\EventQueryBuilder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Gère l'affichage de la page d'accueil (§6.13).
 */
class HomeController extends Controller
{
    /**
     * Affiche les 6 prochains évènements (ville de l'utilisateur en premier) et les prochains salons.
     *
     * Entrée : $request (requête HTTP entrante).
     * Sortie : vue home.
     */
    public function index(Request $request): View
    {
        $userCity = $request->user()?->city;

        $events = EventQueryBuilder::applyCityFirstOrdering(
            EventQueryBuilder::baseListingQuery()->upcoming(),
            $userCity
        )->limit(6)->get();

        $conventions = EventQueryBuilder::applyCityFirstOrdering(
            EventQueryBuilder::baseListingQuery()
                ->upcoming()
                ->where('type', Event::TYPE_CONVENTION),
            $userCity
        )->limit(6)->get();

        return view('home', [
            'events' => $events,
            'conventions' => $conventions,
        ]);
    }
}
