<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class TrackApiUsage
{
    /**
     * Sensitive fields that should be masked in logs.
     */
    private array $sensitiveFields = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'token',
        'api_key',
        'secret',
        'credit_card',
        'card_number',
        'cvv',
        'ssn',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);

        $response = $next($request);

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        $this->logApiRequest($request, $response, $duration);

        return $response;
    }

    /**
     * Log API request details.
     */
    private function logApiRequest(Request $request, Response $response, float $duration): void
    {
        $context = [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'path' => $request->path(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'user_id' => $request->user()?->id,
            'status_code' => $response->getStatusCode(),
            'duration_ms' => $duration,
            'request_id' => $request->header('X-Request-ID', uniqid('req_', true)),
            'input' => $this->maskSensitiveData($request->except($this->sensitiveFields)),
        ];

        // Log level based on response status
        if ($response->getStatusCode() >= 500) {
            Log::channel('api')->error('API Request - Server Error', $context);
        } elseif ($response->getStatusCode() >= 400) {
            Log::channel('api')->warning('API Request - Client Error', $context);
        } else {
            Log::channel('api')->info('API Request', $context);
        }
    }

    /**
     * Mask sensitive data in request input.
     */
    private function maskSensitiveData(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->maskSensitiveData($value);
            } elseif (is_string($key) && $this->isSensitiveField($key)) {
                $data[$key] = '********';
            }
        }

        return $data;
    }

    /**
     * Check if a field name is sensitive.
     */
    private function isSensitiveField(string $field): bool
    {
        $field = strtolower($field);

        foreach ($this->sensitiveFields as $sensitiveField) {
            if (str_contains($field, $sensitiveField)) {
                return true;
            }
        }

        return false;
    }
}
