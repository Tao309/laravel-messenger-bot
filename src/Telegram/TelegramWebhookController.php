<?php

namespace Tao309\MessengerBot\Telegram;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Tao309\MessengerBot\Contracts\WebhookAuthenticatorInterface;
use Tao309\MessengerBot\Contracts\WebhookEventProcessorInterface;
use Tao309\MessengerBot\Enums\MessengerPlatform;
use Throwable;

readonly class TelegramWebhookController
{
    public function __construct(
        private TelegramWebhookHandler $handler,
        private WebhookAuthenticatorInterface $authenticator,
        private WebhookEventProcessorInterface $eventProcessor,
    ) {}

    public function __invoke(
        Request $request,
        string $botKey,
    ): JsonResponse {
        if (! $this->authenticator->authenticate($request, $botKey)) {
            return response()->json(['ok' => false], 403);
        }

        $updateId = $request->input('update_id');

        if (! is_int($updateId) || $updateId < 0) {
            return response()->json(['ok' => false], 400);
        }

        try {
            $processed = $this->eventProcessor->process(
                MessengerPlatform::Telegram->value,
                $botKey,
                (string) $updateId,
                fn () => $this->handler->handle(
                    $botKey,
                    $request->json()->all(),
                ),
            );

            if (! $processed) {
                Log::info('Telegram webhook update was not claimed', [
                    'bot_key' => $botKey,
                    'update_id' => $updateId,
                ]);
            }
        } catch (Throwable $exception) {
            Log::error('Telegram webhook processing failed', [
                'bot_key' => $botKey,
                'update_id' => $updateId,
                'exception_class' => $exception::class,
                'event_type' => $request->has('message')
                    ? 'message'
                    : ($request->has('callback_query')
                        ? 'callback_query'
                        : 'other'),
            ]);

            return response()->json(['ok' => false], 500);
        }

        return response()->json(['ok' => true]);
    }
}
