<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Ends the session of a staff member whose account has been switched off. */
class EnsureActive
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()->active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'This account has been switched off.');
        }

        return $next($request);
    }
}
