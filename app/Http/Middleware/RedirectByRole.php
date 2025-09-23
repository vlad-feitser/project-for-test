<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectByRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        $path = $request->path();

        if ($user->hasRole('user') && str_contains($path, 'admin')) {
            return redirect()->route('dashboard');
        }

        if ($user && $user->hasRole('admin') && $request->path() === 'dashboard') {
            return redirect()->route('admin.dashboard');
        }
        return $next($request);
    }
}
