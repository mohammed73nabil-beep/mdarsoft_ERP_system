<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChange
{
    private array $allowedRoutes = ['change.password', 'change.password.submit', 'logout', 'login'];

    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->must_change_password) {
            $routeName = $request->route()?->getName();
            if (! in_array($routeName, $this->allowedRoutes, true)) {
                return redirect()->route('change.password');
            }
        }

        return $next($request);
    }
}
