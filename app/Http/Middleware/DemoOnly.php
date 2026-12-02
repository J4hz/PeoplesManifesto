<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Routes that exist only to show the platform, such as the phone simulator
 * and the fake Paystack confirmation. They are not found on a live site.
 */
class DemoOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('civic.demo.enabled'), 404);

        return $next($request);
    }
}
