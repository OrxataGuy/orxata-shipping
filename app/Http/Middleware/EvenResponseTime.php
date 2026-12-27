<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Timebox;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes every answer take at least the same time.
 *
 * Sending an email takes a second or two. Without this, a quick answer
 * from the password reset form would mean "that email has no account".
 */
class EvenResponseTime
{
    private const int MICROSECONDS = 2_500_000;

    public function __construct(private readonly Timebox $timebox) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $this->timebox->call(fn () => $next($request), self::MICROSECONDS);
    }
}
