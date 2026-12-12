<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Añade una política CSP estricta y el resto de cabeceras defensivas.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $devServer = '';
        if (Vite::isRunningHot()) {
            $hot = trim((string) @file_get_contents(public_path('hot')));
            $devServer = ' '.$hot.' '.preg_replace('/^http/', 'ws', $hot);
        }

        // El editor (ProseMirror) necesita estilos en línea; el sitio público no.
        $styleSrc = $request->is('admin', 'admin/*') ? "'self' 'unsafe-inline'" : "'self'";

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self'".$devServer,
            'style-src '.$styleSrc.$devServer,
            "img-src 'self' https: data:",
            "font-src 'self'".$devServer,
            "connect-src 'self'".$devServer,
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if ($request->is('admin', 'admin/*')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
