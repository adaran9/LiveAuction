<?php

namespace App\Http\Controllers;

use App\Interfaces\NotificationServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function markAllRead(Request $request, NotificationServiceInterface $notifications): RedirectResponse
    {
        $notifications->markAllRead((int) $request->user()?->id);

        return back();
    }
}
