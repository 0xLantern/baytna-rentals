<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Language comes from the signed-in user, else the session (login/sign-up pages). */
class SetLocale
{
    public const LOCALES = ['en' => 'English', 'ar' => 'العربية'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = ($request->is('portal*') ? $request->user('tenant')?->locale : $request->user()?->locale)
            ?? $request->session()->get('locale');

        if (isset(self::LOCALES[$locale])) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
