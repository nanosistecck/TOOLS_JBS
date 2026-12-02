<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMaster
{
    /**
     * Garante que apenas o usuário master acesse a área administrativa.
     * Fail-closed: sem a flag, a requisição é negada.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->is_master) {
            abort(403);
        }

        return $next($request);
    }
}
