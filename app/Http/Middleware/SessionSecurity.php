<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SessionSecurity
{
    public function handle(Request $request, Closure $next)
    {
        // Runs after TrustProxies and before the web session starts.
        $local = in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            && in_array($request->getHost(), ['localhost', '127.0.0.1', '[::1]'], true)
            && ! $request->isFromTrustedProxy();
        $secure = config('session.force_secure') || $request->isSecure() || (app()->environment('production') && ! $local);
        config(['session.secure' => $secure]);

        return $next($request);
    }
}
