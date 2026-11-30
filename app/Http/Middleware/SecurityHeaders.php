<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser-side defences on every response. The Content-Security-Policy only lets the page run
 * our own scripts plus inline scripts carrying this request's nonce (@vite adds it to its tags),
 * and only connect to us and the Reverb server.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $response->headers->set('Content-Security-Policy', $this->policy($nonce));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->remove('X-Powered-By');
        header_remove('X-Powered-By');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function policy(string $nonce): string
    {
        $scripts = ["'self'", "'nonce-{$nonce}'"];
        $connect = ["'self'", $this->reverbOrigin()];
        $styles = ["'self'", "'unsafe-inline'"]; // Vue style bindings and UI positioning use inline styles.

        // Local development only: dev tools (Boost's browser logger) inject inline scripts without
        // a nonce. Tests and production keep the strict nonce policy.
        if (app()->isLocal()) {
            $scripts = ["'self'", "'unsafe-inline'"];
        }

        // Local development: the Vite dev server serves scripts and pushes hot reloads.
        if (app()->isLocal() && File::exists(public_path('hot'))) {
            $vite = rtrim(trim(File::get(public_path('hot'))), '/');
            array_push($scripts, $vite);
            array_push($styles, $vite);
            array_push($connect, $vite, preg_replace('#^http#', 'ws', $vite));
        }

        return implode('; ', [
            "default-src 'self'",
            'script-src '.implode(' ', $scripts),
            'style-src '.implode(' ', $styles),
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            'connect-src '.implode(' ', array_filter($connect)),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }

    private function reverbOrigin(): ?string
    {
        $options = (array) config('broadcasting.connections.reverb.options');
        $host = $options['host'] ?? null;

        if (! is_string($host) || $host === '') {
            return null;
        }

        $scheme = ($options['scheme'] ?? 'http') === 'https' ? 'wss' : 'ws';

        return "{$scheme}://{$host}:".($options['port'] ?? 443);
    }
}
