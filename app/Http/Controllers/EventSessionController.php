<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventSessionController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        abort(501); // TODO §6.6
    }

    public function update(Request $request, EventSession $session): RedirectResponse
    {
        abort(501); // TODO §6.6
    }

    public function destroy(EventSession $session): RedirectResponse
    {
        abort(501); // TODO §6.6
    }
}
