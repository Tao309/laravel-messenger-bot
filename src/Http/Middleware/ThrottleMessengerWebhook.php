<?php

namespace Tao309\MessengerBot\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottleMessengerWebhook
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = 'messenger:webhook:' . hash(
            'sha256',
            $request->path() . '|' . $request->ip(),
        );

        $maxAttempts = (int) config(
            'messenger-bot.webhook.rate_limit.max_attempts',
            60,
        );

        $decaySeconds = (int) config(
            'messenger-bot.webhook.rate_limit.decay_seconds',
            60,
        );

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $retryAfter = RateLimiter::availableIn($key);

            return response()->json([
                'message' => 'Too Many Requests',
            ], 429)->header('Retry-After', (string) $retryAfter);
        }

        RateLimiter::hit($key, $decaySeconds);

        return $next($request);
    }
}
