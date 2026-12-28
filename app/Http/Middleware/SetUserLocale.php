<?php

namespace App\Http\Middleware;

use App\Services\LanguageService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetUserLocale
{
    public function __construct(private readonly LanguageService $languages)
    {
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale(auth()->user()?->preferred_language ?: $this->guestLocale($request));

        return $next($request);
    }

    /**
     * Language for visitors: chosen on the start page (?lang=, kept in the session), then browser, then APP_LOCALE.
     */
    private function guestLocale(Request $request): string
    {
        $available = $this->languages->getAvailableLanguages();

        // Only on the start page: elsewhere "lang" has other meanings (book search, legal pages)
        if ($request->routeIs('welcome') && in_array($request->query('lang'), $available, true)) {
            $request->session()->put('locale', $request->query('lang'));
        }

        $chosen = $request->session()->get('locale');
        if (in_array($chosen, $available, true)) {
            return $chosen;
        }

        // The first entry applies when the browser sends no language or none that matches
        return $request->getPreferredLanguage(array_values(array_unique([config('app.locale', 'en'), ...$available])));
    }
}
