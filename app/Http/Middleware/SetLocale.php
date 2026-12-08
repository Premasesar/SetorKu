<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware lokalisasi ID / EN untuk SetorKu.
 *
 * Prioritas sumber locale:
 * 1. Session ('locale')
 * 2. Cookie cadangan ('setorku_locale')
 * 3. Default aplikasi ('id')
 *
 * Hanya menerima 'id' dan 'en'; nilai lain otomatis dikembalikan ke 'id'.
 */
class SetLocale
{
    public const SUPPORTED = ['id', 'en'];
    public const DEFAULT_LOCALE = 'id';
    public const SESSION_KEY = 'locale';
    public const COOKIE_NAME = 'setorku_locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get(self::SESSION_KEY);

        if (! is_string($locale) || ! in_array($locale, self::SUPPORTED, true)) {
            $cookieLocale = $request->cookie(self::COOKIE_NAME);
            $locale = is_string($cookieLocale) && in_array($cookieLocale, self::SUPPORTED, true)
                ? $cookieLocale
                : self::DEFAULT_LOCALE;
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
