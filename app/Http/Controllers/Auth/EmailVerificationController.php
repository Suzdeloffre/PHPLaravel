<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        abort(501); // TODO §6.2 bis
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        abort(501); // TODO §6.2 bis
    }

    public function send(Request $request): RedirectResponse
    {
        abort(501); // TODO §6.2 bis
    }
}
