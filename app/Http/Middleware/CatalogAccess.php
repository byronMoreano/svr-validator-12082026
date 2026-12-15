<?php

namespace App\Http\Middleware;

use App\Services\AiProfiles;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CatalogAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user && $request->bearerToken()) {
            $user = $request->user('sanctum');
        }
        if ($user && AiProfiles::catalogRole($user->role)) {
            if ($request->routeIs('dashboard') && $request->isMethod('GET')) {
                return redirect()->route('catalog.questions');
            }
            $read = $request->isMethodSafe() && $request->routeIs('catalog.*');
            $logout = $request->isMethod('POST') && $request->routeIs('logout');
            abort_unless(($user->activo && $read) || $logout, 403);
        }

        return $next($request);
    }
}
