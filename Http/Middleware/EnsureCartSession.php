<?php
namespace App\Modules\Cart\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EnsureCartSession
{
    public function handle(Request $request, Closure $next)
    {
        $cookieName = 'cart_session';
        $sessionId  = $request->cookies->get($cookieName) ?: (string) Str::uuid();
        $response   = $next($request);
        $minutes    = 60 * 24 * 30;
        return $response->cookie($cookieName, $sessionId, $minutes, null, null, false, false, false, 'Lax');
    }
}
