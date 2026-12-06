<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $routeLocale = $request->route('locale');
        $locale = $routeLocale ?: $request->session()->get('locale', config('app.locale', 'en'));
        if (!in_array($locale, ['en', 'hi'], true)) {
            $locale = 'en';
            $request->session()->forget('locale');
        }

        App::setLocale($locale);
        URL::defaults(['locale' => $locale]);

        // The locale is a routing concern, not a controller argument. Removing
        // it keeps existing implicit model bindings and controller signatures
        // unchanged (for example, Request $request, Community $community).
        $request->route()->forgetParameter('locale');

        return $next($request);
    }
}
