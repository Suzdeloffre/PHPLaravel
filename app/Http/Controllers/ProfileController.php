<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        abort(501); // TODO §6.3
    }

    public function update(Request $request): RedirectResponse
    {
        abort(501); // TODO §6.3
    }

    public function confirmDelete(Request $request): View
    {
        abort(501); // TODO §6.3
    }

    public function destroy(Request $request): RedirectResponse
    {
        abort(501); // TODO §6.3
    }
}
