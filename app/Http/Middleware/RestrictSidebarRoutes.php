<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictSidebarRoutes
{
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route()?->getName();

        abort_if($route && $request->user()?->blocksSidebarRoute($route), 403, 'Akses menu ini dibatasi oleh admin.');

        return $next($request);
    }
}
