<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        abort(501); // TODO §6.4
    }

    public function create(): View
    {
        abort(501); // TODO §6.5
    }

    public function preview(Request $request): View
    {
        abort(501); // TODO §6.6
    }

    public function store(Request $request): RedirectResponse
    {
        abort(501); // TODO §6.5, §6.6
    }

    public function show(Event $event): View
    {
        abort(501); // TODO §6.4, §7.2
    }

    public function edit(Event $event): View
    {
        abort(501); // TODO §6.5
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        abort(501); // TODO §6.5, §6.6 (scope)
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        abort(501); // TODO §6.7
    }

    public function cancel(Request $request, Event $event): RedirectResponse
    {
        abort(501); // TODO §6.7
    }

    public function toggleRegistrations(Event $event): RedirectResponse
    {
        abort(501); // TODO §6.10
    }

    public function mine(Request $request): View
    {
        abort(501); // TODO §6.12
    }
}
