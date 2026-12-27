<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['username' => 'Akun dinonaktifkan. Silakan hubungi admin madrasah.']);
        }

        if ($user->must_change_password && ! $request->routeIs('password.force.*', 'logout')) {
            return redirect()->route('password.force.show');
        }

        return $next($request);
    }
}
