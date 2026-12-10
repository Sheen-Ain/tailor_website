<?php

namespace App\Http\Middleware;

use App\Support\License;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLicensed
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('license.*') || License::check()) {
            return $next($request);
        }

        if ($request->ajax()) {
            return response()->json(['message' => 'This copy is not activated.'], 403);
        }

        return redirect()->route('license.show');
    }
}