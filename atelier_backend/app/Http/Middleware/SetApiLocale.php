<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers the shop in the language the visitor chose on the site (sent as Accept-Language):
 * French, English or Arabic. French when the header is missing or unsupported.
 */
class SetApiLocale
{
    public const LOCALES = ['fr', 'en', 'ar'];

    public function handle(Request $request, Closure $next): Response
    {
        // The first locale (French) when no offered language matches.
        app()->setLocale($request->getPreferredLanguage(self::LOCALES) ?? self::LOCALES[0]);

        return $next($request);
    }
}
