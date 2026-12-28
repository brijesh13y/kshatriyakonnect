<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin' => \App\Http\Middleware\AdminMiddleware::class]);
        $middleware->appendToGroup('web', \App\Http\Middleware\SetLocale::class);

        // The main routes are locale-prefixed (for example, /en/login). The
        // authentication middleware runs after route matching, so relying on
        // route('login') here can produce /login, which is not a valid route
        // after a session expires. Preserve the current locale when possible
        // and fall back to the configured application locale.
        $middleware->redirectGuestsTo(function (Request $request): string {
            $locale = $request->route('locale');

            if (!in_array($locale, ['en', 'hi'], true)) {
                $firstSegment = $request->segment(1);
                $locale = in_array($firstSegment, ['en', 'hi'], true)
                    ? $firstSegment
                    : config('app.locale', 'en');
            }

            return route('login', ['locale' => $locale]);
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {})
    ->create();
