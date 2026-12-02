<?php

namespace Tao309\MessengerBot\RateLimiting;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Tao309\MessengerBot\Enums\MessengerPlatform;

class TokenAttemptLimiter
{
    public function tooManyAttempts(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): bool {
        return RateLimiter::tooManyAttempts(
            $this->key($platform, $botKey, $externalId),
            $this->maxAttempts(),
        );
    }

    public function hit(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): void {
        RateLimiter::hit(
            $this->key($platform, $botKey, $externalId),
            $this->decaySeconds(),
        );
    }

    public function clear(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): void {
        RateLimiter::clear(
            $this->key($platform, $botKey, $externalId),
        );
    }

    public function availableIn(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): int {
        return RateLimiter::availableIn(
            $this->key($platform, $botKey, $externalId),
        );
    }

    public function maxAttempts(): int
    {
        return max(
            1,
            (int) config('messenger-bot.rate_limit.token_attempts.max_attempts', 3),
        );
    }

    public function decaySeconds(): int
    {
        return max(
            1,
            (int) config('messenger-bot.rate_limit.token_attempts.decay_seconds', 3600),
        );
    }

    public function lock(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): Lock {
        return Cache::lock(
            $this->key($platform, $botKey, $externalId) . ':lock',
            30,
        );
    }

    private function key(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): string {
        return 'messenger:token-auth:'
            . $platform->value . ':'
            . $botKey . ':'
            . hash('sha256', $externalId);
    }
}
