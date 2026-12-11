<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RecursoAtivo
{
    public function handle(Request $request, Closure $next, string $recurso)
    {
        if (! config("recursos.{$recurso}", false)) {
            return response()->json(['success' => false, 'message' => 'Recurso indisponível.'], 404);
        }

        return $next($request);
    }
}
