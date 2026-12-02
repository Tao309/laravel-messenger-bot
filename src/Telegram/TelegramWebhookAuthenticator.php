<?php

namespace Tao309\MessengerBot\Telegram;

use Illuminate\Http\Request;
use Tao309\MessengerBot\Bots\BotResolver;
use Tao309\MessengerBot\Contracts\WebhookAuthenticatorInterface;
use Tao309\MessengerBot\Enums\MessengerPlatform;

readonly class TelegramWebhookAuthenticator implements WebhookAuthenticatorInterface
{
    public function __construct(
        private BotResolver $botResolver,
    ) {}

    public function authenticate(
        Request $request,
        string $botKey,
    ): bool {
        $botConfig = $this->botResolver->resolve(
            $botKey,
            MessengerPlatform::Telegram,
        );

        $secret = $botConfig['webhook_secret'] ?? null;

        $receivedSecret = $request->header(
            'X-Telegram-Bot-Api-Secret-Token',
        );

        if (
            ! is_string($secret)
            || $secret === ''
            || ! is_string($receivedSecret)
            || $receivedSecret === ''
        ) {
            return false;
        }

        return hash_equals($secret, $receivedSecret);
    }
}
