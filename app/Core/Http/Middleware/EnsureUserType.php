<?php

namespace App\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserType
{
    public function handle(Request $request, Closure $next, string $expectedType): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route($expectedType === 'owner' ? 'portal.login' : 'login');
        }

        if ($user->user_type !== $expectedType) {
            if ($user->isOwner()) {
                return redirect()->route('portal.dashboard');
            }

            return redirect()->route('app.dashboard');
        }

        return $next($request);
    }
}
