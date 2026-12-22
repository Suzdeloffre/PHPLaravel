<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        abort(501); // TODO §6.11
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        abort(501); // TODO §6.11
    }
}
