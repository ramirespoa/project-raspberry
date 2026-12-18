<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Infrastructure\Import\AwardDataBootstrapper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureAwardDataLoaded
{
    public function __construct(
        private readonly AwardDataBootstrapper $bootstrapper,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->bootstrapper->ensureLoaded();

        return $next($request);
    }
}
