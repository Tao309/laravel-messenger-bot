<?php

namespace Tao309\MessengerBot\Bots;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tao309\MessengerBot\Enums\MessengerPlatform;

class BotResolver
{
    public function resolve(
        string $botKey,
        MessengerPlatform $platform,
    ): array {
        $botConfig = config("messenger-bot.bots.{$botKey}");

        if (
            ! is_array($botConfig) ||
            ! ($botConfig['enabled'] ?? false) ||
            ($botConfig['platform'] ?? null) !== $platform->value
        ) {
            throw new NotFoundHttpException(
                "Bot {$botKey} not found",
            );
        }

        $requiredKeys = match ($platform) {
            MessengerPlatform::Telegram => [
                'token',
                'webhook_secret',
            ],
            MessengerPlatform::Vk => [
                'token',
                'secret_key',
                'confirmation_token',
                'group_id',
            ],
            default => throw new NotFoundHttpException("Bot {$botKey} not found"),
        };

        foreach ($requiredKeys as $key) {
            if (
                ! isset($botConfig[$key]) ||
                ! is_string($botConfig[$key]) ||
                trim($botConfig[$key]) === ''
            ) {
                throw new NotFoundHttpException(
                    "Bot configuration {$botKey} is incomplete",
                );
            }
        }

        if (
            $platform === MessengerPlatform::Vk &&
            ! ctype_digit(trim($botConfig['group_id']))
        ) {
            throw new NotFoundHttpException(
                "Bot configuration {$botKey} has an invalid group_id",
            );
        }

        return $botConfig;
    }
}
