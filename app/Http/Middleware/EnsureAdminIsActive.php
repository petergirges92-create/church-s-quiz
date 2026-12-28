<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('admin')->user();

        if ($user && ! $user->is_active) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // FIX: no 'prefix' route param exists anymore.
            return redirect()
                ->route('admin.login')
                ->withErrors(['username' => 'This admin account has been deactivated.']);
        }

        return $next($request);
    }
}
