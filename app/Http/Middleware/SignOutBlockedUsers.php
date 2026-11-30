<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** A user blocked while logged in is signed out on their next request. */
class SignOutBlockedUsers
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->blocked_at !== null) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => __('This account is blocked.')]);
        }

        return $next($request);
    }
}
