<?php

namespace Tao309\MessengerBot\Contracts;

use Tao309\MessengerBot\Enums\MessengerPlatform;

interface MessengerHandlerInterface
{
    public function message(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
        string $text,
        array $profile = [],
    ): array;

    public function callback(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
        string $action,
    ): array;

    public function isAwaitingToken(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): bool;

    public function isMessageRateLimited(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): bool;

    public function canAttemptToken(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): bool;

    public function isValidToken(
        MessengerPlatform $platform,
        string $botKey,
        string $token,
    ): bool;
}
