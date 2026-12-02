<?php

namespace Tao309\MessengerBot\Webhook;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tao309\MessengerBot\Contracts\WebhookEventProcessorInterface;
use Throwable;

class DatabaseWebhookEventProcessor implements WebhookEventProcessorInterface
{
    public function process(
        string $platform,
        string $botKey,
        string $eventId,
        callable $callback,
    ): bool {
        $lockToken = (string) Str::uuid();
        $now = now();

        $inserted = DB::table('messenger_webhook_events')
            ->insertOrIgnore([
                'platform' => $platform,
                'bot_key' => $botKey,
                'event_id' => $eventId,
                'status' => 'processing',
                'locked_at' => $now,
                'lock_token' => $lockToken,
                'attempts' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

        if ($inserted === 0) {
            $lockTimeout = max(
                1,
                (int) config('messenger-bot.webhook.lock_timeout_minutes', 10),
            );

            $claimed = DB::table('messenger_webhook_events')
                ->where('platform', $platform)
                ->where('bot_key', $botKey)
                ->where('event_id', $eventId)
                ->where(function ($query) use ($lockTimeout) {
                    $query->where('status', 'failed')
                        ->orWhere(function ($query) use ($lockTimeout) {
                            $query->where('status', 'processing')
                                ->where(
                                    'locked_at',
                                    '<=',
                                    now()->subMinutes($lockTimeout),
                                );
                        });
                })
                ->update([
                    'status' => 'processing',
                    'locked_at' => $now,
                    'lock_token' => $lockToken,
                    'attempts' => DB::raw('attempts + 1'),
                    'last_error' => null,
                    'updated_at' => $now,
                ]);

            if ($claimed === 0) {
                return false;
            }
        }

        try {
            $callback();

            $updated = DB::table('messenger_webhook_events')
                ->where('platform', $platform)
                ->where('bot_key', $botKey)
                ->where('event_id', $eventId)
                ->where('lock_token', $lockToken)
                ->update([
                    'status' => 'processed',
                    'processed_at' => now(),
                    'locked_at' => null,
                    'lock_token' => null,
                    'last_error' => null,
                    'updated_at' => now(),
                ]);

            if ($updated === 0) {
                Log::warning('Webhook event processing lock was lost', [
                    'platform' => $platform,
                    'bot_key' => $botKey,
                    'event_id' => $eventId,
                ]);

                return false;
            }

            return true;
        } catch (Throwable $exception) {
            try {
                DB::table('messenger_webhook_events')
                    ->where('platform', $platform)
                    ->where('bot_key', $botKey)
                    ->where('event_id', $eventId)
                    ->where('lock_token', $lockToken)
                    ->update([
                        'status' => 'failed',
                        'locked_at' => null,
                        'lock_token' => null,
                        'last_error' => mb_substr(
                            $exception::class . ': ' . $exception->getMessage(),
                            0,
                            1000,
                        ),
                        'updated_at' => now(),
                    ]);
            } catch (Throwable $statusException) {
                Log::error('Failed to update webhook event status', [
                    'platform' => $platform,
                    'bot_key' => $botKey,
                    'event_id' => $eventId,
                    'original_exception' => $exception->getMessage(),
                    'status_exception' => $statusException->getMessage(),
                ]);
            }

            throw $exception;
        }
    }
}
