<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $header = strtolower($request->header('Accept-Language', 'ar'));

        if (str_starts_with($header, 'en')) {
            $locale = 'ar';
        } else {
            $locale = 'ar';
        }

        app()->setLocale($locale);
        config(['app.locale' => $locale]);

        return $next($request);
    }
}
