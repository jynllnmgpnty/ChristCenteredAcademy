<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class PreventConcurrentExportsMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Prevents the same authenticated user or client IP from launching concurrent heavy export jobs.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $identifier = $request->user()?->id ? ('user:' . $request->user()->id) : ('ip:' . $request->ip());
        $lockKey = 'active_export:' . $identifier;

        // Try to acquire an atomic lock for 60 seconds
        $lock = Cache::lock($lockKey, 60);

        if (!$lock->get()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Another export or report is currently being generated for your account. Please wait for it to finish.',
                ], 429);
            }

            return back()->with('error', 'Another export or report is currently being generated for your account. Please wait for it to finish.');
        }

        try {
            return $next($request);
        } finally {
            optional($lock)->release();
        }
    }
}
