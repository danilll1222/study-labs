<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ShoeAdmin
{
    // Вызывается после auth для всей группы, включая прямые запросы к формам.
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user() && (int) $request->user()->is_admin === 1, 403);
        return $next($request);
    }
}
