<?php

namespace Tao309\MessengerBot\RateLimiting;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Tao309\MessengerBot\Enums\MessengerPlatform;

class MessengerRateLimiter
{
    public function tooManyAttempts(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): bool {
        return RateLimiter::tooManyAttempts(
            $this->key($platform, $botKey, $externalId),
            (int) config('messenger-bot.rate_limit.messages.max_attempts', 10),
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

    public function shouldNotify(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): bool {
        $decaySeconds = max(
            1,
            $this->availableIn($platform, $botKey, $externalId),
        );

        return Cache::add(
            $this->notificationKey($platform, $botKey, $externalId),
            true,
            $decaySeconds,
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

        Cache::forget(
            $this->notificationKey($platform, $botKey, $externalId),
        );
    }

    private function notificationKey(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): string {
        return 'messenger:rate-limit-notified:'
            . $platform->value . ':'
            . $botKey . ':'
            . hash('sha256', $externalId);
    }

    private function key(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): string {
        return 'messenger:messages:'
            . $platform->value . ':'
            . $botKey . ':'
            . hash('sha256', $externalId);
    }

    public function consume(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): bool {
        $key = $this->key($platform, $botKey, $externalId);

        $maxAttempts = max(
            1,
            (int) config('messenger-bot.rate_limit.messages.max_attempts', 10),
        );

        $decaySeconds = max(
            1,
            (int) config('messenger-bot.rate_limit.messages.decay_seconds', 60),
        );

        return Cache::lock($key . ':lock', 5)->block(2, function () use (
            $key,
            $maxAttempts,
            $decaySeconds,
        ): bool {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                return false;
            }

            RateLimiter::hit($key, $decaySeconds);

            return true;
        });
    }
}
