<?php

namespace Tao309\MessengerBot\Contracts;

interface TelegramMessengerInterface
{
    /**
     * Отправить сообщение пользователю.
     */
    public function sendMessage(
        string $botKey,
        string $recipientId,
        string $text,
        array $options = [],
    ): array;

    /**
     * Редактировать существующее сообщение.
     */
    public function editMessage(
        string $botKey,
        string $recipientId,
        string $messageId,
        string $text,
        array $options = [],
    ): array;

    /**
     * Подтвердить взаимодействие пользователя.
     */
    public function answerInteraction(
        string $botKey,
        string $interactionId,
        ?string $text = null,
        bool $alert = false,
    ): void;
}
