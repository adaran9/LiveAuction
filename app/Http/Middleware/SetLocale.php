<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the language chosen with the RO / EN switch (stored in the session).
 */
class SetLocale
{
    public const LOCALES = ['en', 'ro'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale');

        // Always set it: without a choice, fall back to the default (no leak between requests in long-lived workers).
        app()->setLocale(is_string($locale) && in_array($locale, self::LOCALES, true) ? $locale : (string) config('app.locale'));

        return $next($request);
    }
}
