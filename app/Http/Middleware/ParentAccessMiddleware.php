<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use App\Models\ParentRecord;

class ParentAccessMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->isParent()) {
            $parent = ParentRecord::with('students')
                ->where('user_id', Auth::id())
                ->first();

            if (!$parent) {
                return redirect()->route('home')
                    ->with('error', 'Parent profile not linked to this account.');
            }

            // Share parent record via request attributes for controller efficiency
            $request->attributes->set('parent', $parent);
        }

        return $next($request);
    }
}
