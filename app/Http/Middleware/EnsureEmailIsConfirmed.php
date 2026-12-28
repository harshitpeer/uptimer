<?php

namespace App\Http\Middleware;

use App\Services\EmailVerification;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsConfirmed
{
    public function __construct(private EmailVerification $verification) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->verification->isRequiredFor($request->user())) {
            return $next($request);
        }

        // The browser reloads the page on this status, which leads to the redirect below.
        abort_if($request->expectsJson(), 409, 'Confirm your email address first.');

        return redirect()->guest(route('verification.notice'));
    }
}
