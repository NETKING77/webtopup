<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class HandleLocale
{
    /**
     * Supported storefront locales.
     *
     * @var array<int, string>
     */
    public const SUPPORTED_LOCALES = ['id', 'en'];

    /**
     * Supported storefront currencies.
     *
     * @var array<int, string>
     */
    public const SUPPORTED_CURRENCIES = ['IDR', 'USD'];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $rawLocale = strtolower((string) $request->cookie('locale', ''));
        $safeLocale = in_array($rawLocale, self::SUPPORTED_LOCALES, true)
            ? $rawLocale
            : 'id';

        $rawCurrency = strtoupper((string) $request->cookie('currency', ''));
        $safeCurrency = in_array($rawCurrency, self::SUPPORTED_CURRENCIES, true)
            ? $rawCurrency
            : 'IDR';

        App::setLocale($safeLocale);

        $request->attributes->set('locale', $safeLocale);
        $request->attributes->set('currency', $safeCurrency);

        View::share('locale', $safeLocale);
        View::share('currency', $safeCurrency);

        return $next($request);
    }
}
