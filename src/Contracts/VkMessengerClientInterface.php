<?php

namespace Tao309\MessengerBot\Contracts;

interface VkMessengerClientInterface
{
    public function sendMessage(
        string $botKey,
        string $recipientId,
        string $message,
        ?array $keyboard = null,
    ): void;

    public function getUser(
        string $botKey,
        string $userId,
    ): array;
}
