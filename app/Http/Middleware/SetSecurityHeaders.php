<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells browsers to be strict with Uptimer's pages. CSS, JavaScript and fonts
 * don't pass through Laravel, so public/.htaccess covers those.
 */
class SetSecurityHeaders
{
    private const array HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        'Cross-Origin-Opener-Policy' => 'same-origin',
        'Cross-Origin-Resource-Policy' => 'same-site',
    ];

    /**
     * Styles need 'unsafe-inline' for the style attributes in the views and
     * scripts, and images need data: for the icons in the CSS.
     */
    private const string CONTENT_SECURITY_POLICY = "default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; "
        ."object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'";

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Development tools add an inline script to each page, and mark it with this.
        $nonce = config('app.debug') ? Vite::useCspNonce() : null;

        $response = $next($request);

        $response->headers->add(self::HEADERS);

        // Laravel's debug page is built from inline scripts, which the policy would block.
        if (! (config('app.debug') && $response->isServerError())) {
            $response->headers->set('Content-Security-Policy', self::CONTENT_SECURITY_POLICY
                .($nonce === null ? '' : "; script-src 'self' 'nonce-{$nonce}'"));
        }

        // Subdomains are left out, because they may belong to sites that don't use https.
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // PHP adds this one itself, and it gives away the exact version.
        header_remove('X-Powered-By');

        return $response;
    }
}
