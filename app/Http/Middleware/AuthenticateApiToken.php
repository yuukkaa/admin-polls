<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->bearerToken();
        if ($plainToken === null || $plainToken === '') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $hash = hash('sha256', $plainToken);

        /** @var ApiToken|null $apiToken */
        $apiToken = ApiToken::query()
            ->where('token_hash', $hash)
            ->first();

        if ($apiToken === null || $apiToken->isRevoked()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $rateKey = 'api_token:' . $apiToken->id;
        $maxRequests = (int) config('polls.api_rate_limit', 60);

        if (RateLimiter::tooManyAttempts($rateKey, $maxRequests)) {
            $retryAfter = RateLimiter::availableIn($rateKey);

            return response()->json([
                'message' => 'Too Many Requests',
                'retry_after' => $retryAfter,
            ], 429);
        }

        RateLimiter::hit($rateKey, 60);

        $apiToken->forceFill(['last_used_at' => CarbonImmutable::now('UTC')])->saveQuietly();
        $request->attributes->set('api_token', $apiToken);

        return $next($request);
    }
}
