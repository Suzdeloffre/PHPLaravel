<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(): View
    {
        abort(501); // TODO §6.2
    }

    public function store(Request $request): RedirectResponse
    {
        abort(501); // TODO §6.2
    }

    public function destroy(Request $request): RedirectResponse
    {
        abort(501); // TODO §6.2
    }
}
