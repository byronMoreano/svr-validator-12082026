<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckUserRole
{
    /**
     * Verifica que el usuario autenticado tenga uno
     * de los roles permitidos para la ruta.
     *
     * @param string ...$roles
     */
    public function handle(
        Request $request,
        Closure $next,
        ...$roles
    ): Response {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        if (
            in_array(
                $user->role,
                $roles,
                true
            )
        ) {
            return $next($request);
        }

        abort(
            403,
            'Acceso no autorizado.'
        );
    }
}