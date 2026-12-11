<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows the management dashboard in French (labels, dates such as "il y a 2 heures").
 */
class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale('fr');
        Carbon::setLocale('fr');

        return $next($request);
    }
}
