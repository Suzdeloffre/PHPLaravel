<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function request(): View
    {
        abort(501); // TODO §6.2 bis
    }

    public function email(Request $request): RedirectResponse
    {
        abort(501); // TODO §6.2 bis
    }

    public function edit(Request $request, string $token): View
    {
        abort(501); // TODO §6.2 bis
    }

    public function update(Request $request): RedirectResponse
    {
        abort(501); // TODO §6.2 bis
    }
}
