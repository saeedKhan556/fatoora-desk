<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = session('locale', 'ar');
        app()->setLocale(in_array($locale, ['ar', 'en']) ? $locale : 'ar');

        return $next($request);
    }
}