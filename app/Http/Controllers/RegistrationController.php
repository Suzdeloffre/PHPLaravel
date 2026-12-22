<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        abort(501); // TODO §6.12
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        abort(501); // TODO §6.8
    }

    public function withdraw(Registration $registration): RedirectResponse
    {
        abort(501); // TODO §6.9
    }

    public function accept(Registration $registration): RedirectResponse
    {
        abort(501); // TODO §6.10
    }

    public function refuse(Registration $registration): RedirectResponse
    {
        abort(501); // TODO §6.10
    }

    public function remove(Registration $registration): RedirectResponse
    {
        abort(501); // TODO §6.10
    }
}
