<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GameRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GameRequestController extends Controller
{
    public function index(): View
    {
        abort(501); // TODO §6.14
    }

    public function approve(GameRequest $gameRequest): RedirectResponse
    {
        abort(501); // TODO §6.14
    }

    public function reject(GameRequest $gameRequest): RedirectResponse
    {
        abort(501); // TODO §6.14
    }
}
