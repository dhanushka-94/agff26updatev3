<?php

namespace App\Http\Middleware;

use App\Support\Access;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (!Access::can($permission, $request->user()?->role)) {
            abort(403, 'You do not have permission to access that page.');
        }

        return $next($request);
    }
}
