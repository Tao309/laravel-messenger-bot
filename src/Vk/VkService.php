<?php

namespace Tao309\MessengerBot\Vk;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tao309\MessengerBot\Bots\BotResolver;
use Tao309\MessengerBot\Contracts\VkMessengerClientInterface;
use Tao309\MessengerBot\Enums\MessengerPlatform;

class VkService implements VkMessengerClientInterface
{
    private const string API_URL = 'https://api.vk.com/method/';

    private const string API_VERSION = '5.199';

    public function __construct(
        private readonly BotResolver $botResolver,
    ) {}

    public function sendMessage(
        string $botKey,
        string $recipientId,
        string $message,
        ?array $keyboard = null,
    ): void {
        $params = [
            'peer_id' => $recipientId,
            'random_id' => random_int(1, 2147483647),
            'message' => $message,
        ];

        if ($keyboard !== null) {
            $params['keyboard'] = json_encode(
                $keyboard,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            );
        }

        $response = $this->request($botKey, 'messages.send', $params);

        if (
            ! isset($response['response'])
            || ! is_int($response['response'])
            || $response['response'] <= 0
        ) {
            throw new RuntimeException(
                'VK API returned an invalid messages.send response.'
            );
        }
    }

    public function getUser(string $botKey, string $userId): array
    {
        $response = $this->request($botKey, 'users.get', [
            'user_ids' => $userId,
            'fields' => 'screen_name',
        ]);

        $user = $response['response'][0] ?? null;

        if (! is_array($user)) {
            throw new RuntimeException(
                'VK API returned an invalid users.get response.'
            );
        }

        return $user;
    }

    private function request(
        string $botKey,
        string $method,
        array $params = [],
    ): array {
        $botConfig = $this->botResolver->resolve(
            $botKey,
            MessengerPlatform::Vk,
        );

        $token = $botConfig['token'] ?? null;

        if (! is_string($token) || $token === '') {
            throw new RuntimeException(
                "VK API access token is not configured for bot [{$botKey}]."
            );
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(max(
                    1,
                    (int) config('messenger-bot.http.timeout', 10),
                ))
                ->connectTimeout(max(
                    1,
                    (int) config('messenger-bot.http.connect_timeout', 3),
                ))
                ->post(self::API_URL . $method, [
                    ...$params,
                    'access_token' => $token,
                    'v' => self::API_VERSION,
                ])
                ->throw();

            $data = $response->json();

            if (! is_array($data)) {
                Log::warning('VK API returned an invalid JSON response', [
                    'bot_key' => $botKey,
                    'method' => $method,
                    'status' => $response->status(),
                ]);

                throw new RuntimeException(
                    'VK API returned an invalid JSON response.'
                );
            }

            if (isset($data['error'])) {
                $error = $data['error'];

                if (! is_array($error)) {
                    Log::warning('VK API returned an invalid error response', [
                        'bot_key' => $botKey,
                        'method' => $method,
                    ]);

                    throw new RuntimeException(
                        'VK API returned an invalid error response.'
                    );
                }

                $errorCode = is_int($error['error_code'] ?? null)
                    ? $error['error_code']
                    : 'unknown';

                $errorMessage = is_string($error['error_msg'] ?? null)
                    ? $error['error_msg']
                    : 'Unknown error';

                Log::warning('VK API returned an error', [
                    'bot_key' => $botKey,
                    'method' => $method,
                    'error_code' => $errorCode,
                    'error_msg' => $errorMessage,
                ]);

                throw new RuntimeException(
                    sprintf(
                        'VK API error %s: %s',
                        $errorCode,
                        $errorMessage,
                    )
                );
            }

            return $data;
        } catch (ConnectionException|RequestException $exception) {
            Log::error('VK API HTTP request failed', [
                'bot_key' => $botKey,
                'method' => $method,
                'exception_class' => $exception::class,
            ]);

            throw $exception;
        }
    }
}
