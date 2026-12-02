<?php

namespace Tao309\MessengerBot\Vk;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Tao309\MessengerBot\Bots\BotResolver;
use Tao309\MessengerBot\Contracts\WebhookAuthenticatorInterface;
use Tao309\MessengerBot\Contracts\WebhookEventProcessorInterface;
use Tao309\MessengerBot\Enums\MessengerPlatform;
use Throwable;

readonly class VkWebhookController
{
    public function __construct(
        private VkWebhookHandler $handler,
        private WebhookAuthenticatorInterface $authenticator,
        private WebhookEventProcessorInterface $eventProcessor,
        private BotResolver $botResolver,
    ) {}

    public function __invoke(
        Request $request,
        string $botKey,
    ): Response {
        $botConfig = $this->botResolver->resolve(
            $botKey,
            MessengerPlatform::Vk,
        );

        $payload = $request->json()->all();

        $receivedGroupId = $payload['group_id'] ?? null;

        // VK confirmation request does not contain a secret.
        if ($request->input('type') === 'confirmation') {
            if (! $this->hasValidGroupId(
                $receivedGroupId,
                $botConfig['group_id'],
            )) {
                return response('Forbidden', 403);
            }

            return response($botConfig['confirmation_token'], 200)
                ->header('Content-Type', 'text/plain');
        }

        // All regular events must pass secret authentication.
        if (! $this->authenticator->authenticate($request, $botKey)) {
            return response('Forbidden', 403);
        }

        if (! $this->hasValidGroupId(
            $receivedGroupId,
            $botConfig['group_id'],
        )) {
            Log::warning('VK webhook group ID mismatch', [
                'bot_key' => $botKey,
            ]);

            return response('Forbidden', 403);
        }

        $eventId = $request->input('event_id');

        if (! is_string($eventId)) {
            return response('Bad Request', 400);
        }

        $eventId = trim($eventId);

        if ($eventId === '' || strlen($eventId) > 128) {
            return response('Bad Request', 400);
        }

        try {
            $processed = $this->eventProcessor->process(
                MessengerPlatform::Vk->value,
                $botKey,
                $eventId,
                fn () => $this->handler->handle(
                    $botKey,
                    $request->json()->all(),
                ),
            );

            if (! $processed) {
                Log::info('VK webhook event was not finalized by this worker', [
                    'bot_key' => $botKey,
                    'event_id' => $eventId,
                ]);
            }
        } catch (Throwable $exception) {
            Log::error('VK webhook processing failed', [
                'bot_key' => $botKey,
                'event_id' => $eventId,
                'event_type' => $request->input('type'),
                'group_id' => $receivedGroupId,
                'exception' => $exception::class,
            ]);

            return response('Internal Server Error', 500);
        }

        return response('ok', 200)
            ->header('Content-Type', 'text/plain');
    }

    private function hasValidGroupId(
        mixed $receivedGroupId,
        string $expectedGroupId,
    ): bool {
        return
            (is_string($receivedGroupId) || is_int($receivedGroupId))
            && (string) $receivedGroupId === $expectedGroupId;
    }
}
