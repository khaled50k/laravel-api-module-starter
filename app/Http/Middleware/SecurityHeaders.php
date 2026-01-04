<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Security headers to apply to all API responses.
     */
    private array $securityHeaders = [
        // Prevent MIME-type sniffing
        'X-Content-Type-Options' => 'nosniff',

        // Prevent clickjacking
        'X-Frame-Options' => 'DENY',

        // Enable XSS protection in older browsers
        'X-XSS-Protection' => '1; mode=block',

        // Enforce HTTPS
        'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains; preload',

        // Control referrer information
        'Referrer-Policy' => 'strict-origin-when-cross-origin',

        // Disable various browser features for security
        'Permissions-Policy' => 'geolocation=(), microphone=(), camera=(), payment=(), usb=(), magnetometer=(), gyroscope=(), accelerometer=()',

        // Prevent caching of sensitive data
        'Cache-Control' => 'no-store, no-cache, must-revalidate, proxy-revalidate',
        'Pragma' => 'no-cache',
        'Expires' => '0',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach ($this->securityHeaders as $header => $value) {
            $response->headers->set($header, $value);
        }

        // Add Content-Security-Policy for API responses
        if ($request->is('api/*')) {
            $response->headers->set('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");
        }

        return $response;
    }
}
