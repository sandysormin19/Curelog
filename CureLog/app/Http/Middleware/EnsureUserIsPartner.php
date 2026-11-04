<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsPartner
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isPartner(), 403);

        return $next($request);
    }
}
