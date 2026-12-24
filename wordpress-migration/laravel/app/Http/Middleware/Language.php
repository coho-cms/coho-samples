<?php

namespace App\Http\Middleware;

use App\Library;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * What language to answer in, which is the one that the address belongs to. It is worked out
 * before anything else, so that a page saying that there is nothing here is in it too.
 */
final class Language
{
    public function __construct(private readonly Library $library)
    {
    }

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale($this->library->languageOf(rawurldecode($request->getPathInfo())));

        return $next($request);
    }
}
