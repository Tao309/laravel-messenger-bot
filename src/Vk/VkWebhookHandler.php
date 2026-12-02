<?php

namespace Tao309\MessengerBot\Vk;

use Illuminate\Support\Facades\Log;
use Tao309\MessengerBot\Contracts\MessengerHandlerInterface;
use Tao309\MessengerBot\Contracts\VkMessengerClientInterface;
use Tao309\MessengerBot\Enums\MessengerPlatform;
use Throwable;

readonly class VkWebhookHandler
{
    public function __construct(
        private MessengerHandlerInterface $commandHandler,
        private VkMessengerClientInterface $client,
        private VkKeyboard $keyboard,
    ) {}

    public function handle(string $botKey, array $payload): void
    {
        if (($payload['type'] ?? null) !== 'message_new') {
            return;
        }

        $message = $payload['object']['message'] ?? null;

        if (! is_array($message)) {
            return;
        }

        $externalId = $message['from_id'] ?? null;
        $peerId = $message['peer_id'] ?? null;
        $text = $message['text'] ?? null;

        if (
            ! is_int($externalId)
            || $externalId <= 0
            || ! is_int($peerId)
            || $peerId <= 0
            || ! is_string($text)
        ) {
            return;
        }

        $text = trim($text);

        if ($text === '') {
            return;
        }

        $externalId = (string) $externalId;
        $peerId = (string) $peerId;

        $normalizedText = mb_strtolower($text);

        if ($normalizedText === 'начать' || $normalizedText === '/start') {
            $normalizedText = '/start';
        }

        $isAwaitingToken = $this->commandHandler->isAwaitingToken(
            MessengerPlatform::Vk,
            $botKey,
            $externalId,
        );

        $response = match ($normalizedText) {
            '/start' => $this->assembleMessage($botKey, $externalId, '/start'),
            'профиль' => $this->assembleCallback($botKey, $externalId, 'profile'),
            'товары' => $this->assembleCallback($botKey, $externalId, 'products'),
            'статистика' => $this->assembleCallback($botKey, $externalId, 'statistics'),
            'настройки' => $this->assembleCallback($botKey, $externalId, 'settings'),
            'назад' => $this->assembleCallback(
                $botKey,
                $externalId,
                $isAwaitingToken ? 'cancel_auth' : 'main',
            ),

            'сменить api-токен' => $this->assembleMessage($botKey, $externalId, '/auth'),
            'отвязать аккаунт' => $this->assembleCallback($botKey, $externalId, 'logout'),
            'да, отвязать' => $this->assembleCallback($botKey, $externalId, 'confirm_logout'),
            'отмена' => $this->assembleCallback($botKey, $externalId, 'cancel_logout'),
            default => $this->handleDefaultMessage(
                $botKey,
                $externalId,
                $text,
                $isAwaitingToken,
            ),
        };

        $this->sendResponse($botKey, $peerId, $response);
    }

    private function assembleCallback(
        string $botKey,
        string $externalId,
        string $action,
    ): array {
        return $this->commandHandler->callback(
            MessengerPlatform::Vk,
            $botKey,
            $externalId,
            $action,
        );
    }

    private function assembleMessage(
        string $botKey,
        string $externalId,
        string $text,
        array $profile = [],
    ): array {
        return $this->commandHandler->message(
            MessengerPlatform::Vk,
            $botKey,
            $externalId,
            $text,
            $profile,
        );
    }

    private function sendResponse(string $botKey, string $peerId, array $response): void
    {
        $text = $response['text'] ?? null;

        if (! is_string($text) || $text === '') {
            return;
        }

        $keyboard = null;

        if (! ($response['keep_keyboard'] ?? false)) {
            $keyboard = match ($response['keyboard'] ?? null) {
                'main' => $this->keyboard->main(),
                'back' => $this->keyboard->back(),
                'settings' => $this->keyboard->settings(),
                'confirm_logout' => $this->keyboard->confirmLogout(),
                'auth' => $this->keyboard->auth(),
                default => [
                    'buttons' => [],
                ],
            };
        }

        $this->client->sendMessage(
            botKey: $botKey,
            recipientId: $peerId,
            message: $text,
            keyboard: $keyboard,
        );
    }

    private function getProfile(string $botKey, string $externalId): array
    {
        try {
            $profile = $this->client->getUser($botKey, $externalId);

            if (! is_array($profile)) {
                return [];
            }

            return [
                'username' => is_string($profile['screen_name'] ?? null)
                    ? $profile['screen_name']
                    : null,
                'first_name' => is_string($profile['first_name'] ?? null)
                    ? $profile['first_name']
                    : null,
            ];
        } catch (Throwable $exception) {
            Log::warning('Unable to retrieve VK user profile', [
                'bot_key' => $botKey,
                'user_id' => $externalId,
                'exception_class' => $exception::class,
            ]);

            return [];
        }
    }

    private function shouldLoadProfile(string $text): bool
    {
        return ! str_starts_with($text, '/');
    }

    private function handleDefaultMessage(
        string $botKey,
        string $externalId,
        string $text,
        bool $isAwaitingToken,
    ): array {
        $profile = [];

        if (
            $isAwaitingToken
            && $this->shouldLoadProfile($text)
            && ! $this->commandHandler->isMessageRateLimited(
                MessengerPlatform::Vk,
                $botKey,
                $externalId,
            )
            && $this->commandHandler->canAttemptToken(
                MessengerPlatform::Vk,
                $botKey,
                $externalId,
            )
            && $this->commandHandler->isValidToken(
                MessengerPlatform::Vk,
                $botKey,
                $text,
            )
        ) {
            $profile = $this->getProfile($botKey, $externalId);
        }

        return $this->assembleMessage(
            $botKey,
            $externalId,
            $text,
            $profile,
        );
    }
}
