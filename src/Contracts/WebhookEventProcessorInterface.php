<?php

namespace Tao309\MessengerBot\Contracts;

interface WebhookEventProcessorInterface
{
    /**
     * Processes a webhook event with at most one active handler at a time.
     *
     * Returns false if the event is already being processed,
     * has already been processed, or could not be claimed.
     *
     * @param  callable(): mixed  $callback
     */
    public function process(
        string $platform,
        string $botKey,
        string $eventId,
        callable $callback,
    ): bool;
}
