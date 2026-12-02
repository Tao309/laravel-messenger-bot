<?php

namespace Tao309\MessengerBot\Vk;

use Illuminate\Http\Request;
use Tao309\MessengerBot\Bots\BotResolver;
use Tao309\MessengerBot\Contracts\WebhookAuthenticatorInterface;
use Tao309\MessengerBot\Enums\MessengerPlatform;

readonly class VkWebhookAuthenticator implements WebhookAuthenticatorInterface
{
    public function __construct(
        private BotResolver $botResolver,
    ) {}

    public function authenticate(Request $request, string $botKey): bool
    {
        $botConfig = $this->botResolver->resolve(
            $botKey,
            MessengerPlatform::Vk,
        );

        $secret = $botConfig['secret_key'] ?? null;
        $providedSecret = $request->json('secret');

        if (
            ! is_string($secret)
            || $secret === ''
            || ! is_string($providedSecret)
            || $providedSecret === ''
        ) {
            return false;
        }

        return hash_equals($secret, $providedSecret);
    }
}
