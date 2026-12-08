<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supportedLocales = ['en', 'ps', 'fa'];
        $locale = $request->hasSession() ? $request->session()->get('locale') : null;

        if (! $locale) {
            $preferredLanguage = explode(',', (string) $request->header('Accept-Language', 'en'))[0];
            $locale = strtolower(substr(trim($preferredLanguage), 0, 2));
        }

        if (! in_array($locale, $supportedLocales, true)) {
            $locale = in_array(config('app.locale'), $supportedLocales, true)
                ? config('app.locale')
                : 'en';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
