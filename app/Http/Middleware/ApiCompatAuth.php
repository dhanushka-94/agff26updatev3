<?php

namespace App\Http\Middleware;

use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\ApiTokenStore;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ApiCompatAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $this->cors($request);

        if ($request->isMethod('OPTIONS')) {
            return response('', 204);
        }

        $identity = $request->ip() ?: 'unknown';
        if (RateLimiter::tooManyAttempts('api_rate:'.$identity, 100)) {
            return ApiResponse::error(429, 'Too many API requests. Try again in a minute.', 'Rate limit exceeded')
                ->header('Retry-After', '60');
        }
        RateLimiter::hit('api_rate:'.$identity, 60);

        if ($request->query->has('token')) {
            return ApiResponse::error(401, 'Unauthorized: query-string tokens are not accepted', 'Authentication failed');
        }

        $provided = $this->providedToken($request);
        $apiToken = $provided !== '' ? ApiTokenStore::authenticate($provided) : null;
        $tokenOk = $apiToken !== null;

        if ($provided !== '' && !$tokenOk) {
            if (RateLimiter::tooManyAttempts('api_auth_fail:'.$identity, 20)) {
                return ApiResponse::error(429, 'Too many failed API authentication attempts.', 'Rate limit exceeded')
                    ->header('Retry-After', '900');
            }
            RateLimiter::hit('api_auth_fail:'.$identity, 15 * 60);
            return ApiResponse::error(401, 'Unauthorized: Invalid or missing API credentials', 'Authentication failed');
        }

        if ($tokenOk) {
            $tokenKey = 'api_rate_token:'.($apiToken->id ?: 'env');
            if (RateLimiter::tooManyAttempts($tokenKey, 100)) {
                return ApiResponse::error(429, 'Too many API requests. Try again in a minute.', 'Rate limit exceeded')
                    ->header('Retry-After', '60');
            }
            RateLimiter::hit($tokenKey, 60);
            ApiTokenStore::touch($apiToken);

            if (!in_array(strtoupper($request->method()), ['GET', 'HEAD'], true)) {
                return ApiResponse::error(403, 'Forbidden: this API token is read-only', 'Authorization failed');
            }
        }

        $sessionUser = Auth::guard('web')->user();
        $sessionOk = $sessionUser && $sessionUser->isActive();

        if (!$tokenOk && !$sessionOk) {
            return ApiResponse::error(401, 'Unauthorized: Invalid or missing API credentials', 'Authentication failed');
        }

        if (!$tokenOk && $sessionOk && !Access::can($this->requiredPermission($request), $sessionUser->role)) {
            return ApiResponse::error(403, 'Forbidden: your account cannot use this API action', 'Authorization failed');
        }

        if (!$tokenOk && $sessionOk && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $csrf = $request->header('X-CSRF-Token') ?: $request->input('_token');
            if (!$csrf || !hash_equals((string) $request->session()->token(), (string) $csrf)) {
                return ApiResponse::error(403, 'Forbidden: invalid CSRF token', 'Authorization failed');
            }
        }

        $request->attributes->set('api_via_token', $tokenOk);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        return $response;
    }

    private function providedToken(Request $request): string
    {
        $header = (string) $request->header('X-Api-Token', '');
        if ($header !== '') {
            return $header;
        }
        $auth = (string) $request->header('Authorization', '');
        if (preg_match('/^Bearer\s+(\S+)$/i', $auth, $m)) {
            return $m[1];
        }
        return '';
    }

    private function requiredPermission(Request $request): string
    {
        $path = trim($request->path(), '/');
        $method = strtoupper($request->method());
        if (str_ends_with($path, 'contacts.php')) {
            return 'contacts.view';
        }
        if (str_ends_with($path, 'versions.php')) {
            return 'versions.view';
        }
        if (str_ends_with($path, 'references.php')) {
            return in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) ? 'references.edit' : 'references.view';
        }
        return 'dashboard.view';
    }

    private function cors(Request $request): void
    {
        $origin = (string) $request->headers->get('Origin', '');
        $allowed = $request->getSchemeAndHttpHost();
        header('Vary: Origin');
        if ($origin !== '' && hash_equals($allowed, $origin)) {
            header('Access-Control-Allow-Origin: '.$origin);
            header('Access-Control-Allow-Credentials: true');
        }
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Api-Token, X-Requested-With, X-CSRF-Token');
    }
}
