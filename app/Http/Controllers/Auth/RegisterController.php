<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        abort(501); // TODO §6.1
    }

    public function store(Request $request): RedirectResponse
    {
        abort(501); // TODO §6.1
    }
}
