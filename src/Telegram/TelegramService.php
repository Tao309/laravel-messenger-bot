<?php

namespace Tao309\MessengerBot\Telegram;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tao309\MessengerBot\Bots\BotResolver;
use Tao309\MessengerBot\Contracts\TelegramMessengerInterface;
use Tao309\MessengerBot\Enums\MessengerPlatform;

class TelegramService implements TelegramMessengerInterface
{
    public function __construct(
        private readonly BotResolver $botResolver,
    ) {}

    public function sendMessage(
        string $botKey,
        string $recipientId,
        string $text,
        array $options = [],
    ): array {
        return $this->request($botKey, 'sendMessage', [
            ...$options,
            'chat_id' => $recipientId,
            'text' => $text,
        ]);
    }

    public function editMessage(
        string $botKey,
        string $recipientId,
        string $messageId,
        string $text,
        array $options = [],
    ): array {
        return $this->request($botKey, 'editMessageText', [
            ...$options,
            'chat_id' => $recipientId,
            'message_id' => $messageId,
            'text' => $text,
        ]);
    }

    public function answerInteraction(
        string $botKey,
        string $interactionId,
        ?string $text = null,
        bool $alert = false,
    ): void {
        $params = [
            'callback_query_id' => $interactionId,
            'show_alert' => $alert,
        ];

        if ($text !== null) {
            $params['text'] = $text;
        }

        $this->request($botKey, 'answerCallbackQuery', $params);
    }

    private function request(
        string $botKey,
        string $method,
        array $params = [],
    ): array {
        $botConfig = $this->botResolver->resolve(
            $botKey,
            MessengerPlatform::Telegram,
        );

        $token = $botConfig['token'] ?? null;

        if (! is_string($token) || $token === '') {
            throw new RuntimeException(
                "Telegram API token is not configured for bot [{$botKey}]."
            );
        }

        try {
            $response = Http::acceptJson()
                ->timeout(max(
                    1,
                    (int) config('messenger-bot.http.timeout', 10),
                ))
                ->connectTimeout(max(
                    1,
                    (int) config('messenger-bot.http.connect_timeout', 3),
                ))
                ->post(
                    "https://api.telegram.org/bot{$token}/{$method}",
                    $params,
                )
                ->throw();

            $result = $response->json();

            if (! is_array($result)) {
                Log::warning('Telegram API returned an invalid JSON response', [
                    'bot_key' => $botKey,
                    'method' => $method,
                    'status' => $response->status(),
                ]);

                throw new RuntimeException(
                    'Telegram API returned an invalid JSON response.'
                );
            }

            if (($result['ok'] ?? null) !== true) {
                $description = $result['description'] ?? 'Telegram API error.';

                if (! is_string($description)) {
                    $description = 'Telegram API returned an invalid error response.';
                }

                Log::warning('Telegram API returned an error', [
                    'bot_key' => $botKey,
                    'method' => $method,
                    'error_code' => is_int($result['error_code'] ?? null)
                        ? $result['error_code']
                        : null,
                    'description' => mb_substr($description, 0, 500),
                ]);

                throw new RuntimeException($description);
            }

            return $result;
        } catch (ConnectionException|RequestException $exception) {
            Log::error('Telegram API HTTP request failed', [
                'bot_key' => $botKey,
                'method' => $method,
                'exception_class' => $exception::class,
            ]);

            throw $exception;
        }
    }
}
