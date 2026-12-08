<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;

/**
 * Mengganti bahasa antarmuka aplikasi (ID / EN).
 */
class LocaleController extends Controller
{
    public function switch(Request $request, string $locale): RedirectResponse
    {
        $normalized = strtolower(trim($locale));
        abort_unless(in_array($normalized, SetLocale::SUPPORTED, true), 404);

        $request->session()->put('locale', $normalized);
        Cookie::queue(SetLocale::COOKIE_NAME, $normalized, 60 * 24 * 365);

        App::setLocale($normalized);
        Carbon::setLocale($normalized);

        return redirect()->back(fallback: route('login'));
    }
}
