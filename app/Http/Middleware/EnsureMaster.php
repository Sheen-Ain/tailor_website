<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureMaster
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->user()) {
            if ($request->ajax() || $request->expectsJson()) {
                return response()->json(['message' => __('team.login_required'), 'login_url' => route('login')], 401);
            }
            return redirect()->guest(route('login'));
        }
        abort_unless($request->user()->master_slot === 1, 403);
        return $next($request);
    }
}
