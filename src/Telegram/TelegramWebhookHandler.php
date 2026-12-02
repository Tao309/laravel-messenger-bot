<?php

namespace Tao309\MessengerBot\Telegram;

use Illuminate\Support\Facades\Log;
use Tao309\MessengerBot\Contracts\MessengerHandlerInterface;
use Tao309\MessengerBot\Contracts\TelegramMessengerInterface;
use Tao309\MessengerBot\Enums\MessengerPlatform;
use Throwable;

readonly class TelegramWebhookHandler
{
    public function __construct(
        private TelegramMessengerInterface $telegram,
        private MessengerHandlerInterface $commandHandler,
    ) {}

    /**
     * Основной обработчик Telegram Update.
     */
    public function handle(string $botKey, array $update): void
    {
        if (isset($update['message'])) {
            if (is_array($update['message'])) {
                $this->handleMessage($botKey, $update['message']);
            }

            return;
        }

        if (isset($update['callback_query'])) {
            if (is_array($update['callback_query'])) {
                $this->handleCallback($botKey, $update['callback_query']);
            }
        }
    }

    /**
     * Обработка обычных сообщений.
     */
    private function handleMessage(string $botKey, array $message): void
    {
        $chat = $message['chat'] ?? null;
        $from = $message['from'] ?? null;

        if (! is_array($chat) || ! is_array($from)) {
            return;
        }

        if (($chat['type'] ?? null) !== 'private') {
            return;
        }

        // Не реагируем на сообщения от ботов.
        if (($from['is_bot'] ?? null) !== false) {
            return;
        }

        $telegramId = $from['id'] ?? null;
        $chatId = $chat['id'] ?? null;
        $text = $message['text'] ?? null;

        if (
            ! is_int($telegramId)
            || $telegramId <= 0
            || ! is_int($chatId)
            || $chatId <= 0
            || ! is_string($text)
        ) {
            return;
        }

        $text = trim($text);

        if ($text === '') {
            return;
        }

        $startMatches = [];

        $isStartCommand = preg_match(
            '/^\/start(?:@\w+)?(?:\s+([A-Za-z0-9_-]{1,64}))?$/iu',
            $text,
            $startMatches,
        ) === 1;

        if ($isStartCommand) {
            $startCommand = '/start';

            if (isset($startMatches[1]) && $startMatches[1] !== '') {
                $startCommand .= ' ' . $startMatches[1];
            }

            $result = $this->assembleMessage(
                $botKey,
                $telegramId,
                $startCommand,
            );
        } else {
            $result = match (true) {
                preg_match('/^\/auth(?:@\w+)?$/iu', $text) === 1 => $this->assembleMessage($botKey, $telegramId, '/auth'),

                default => $this->assembleMessage($botKey, $telegramId, $text),
            };
        }

        $this->sendResult($botKey, $chatId, $result);
    }

    /**
     * Передача сообщения в основной обработчик приложения.
     */
    private function assembleMessage(
        string $botKey,
        int $telegramId,
        string $text,
    ): array {
        return $this->commandHandler->message(
            platform: MessengerPlatform::Telegram,
            botKey: $botKey,
            externalId: (string) $telegramId,
            text: $text,
        );
    }

    /**
     * Обработка нажатий Inline Keyboard.
     */
    private function handleCallback(string $botKey, array $callback): void
    {
        $interactionId = $callback['id'] ?? null;

        if (! is_string($interactionId) || $interactionId === '') {
            return;
        }

        // Подтверждаем нажатие, чтобы Telegram убрал индикатор загрузки.
        try {
            $this->telegram->answerInteraction(
                botKey: $botKey,
                interactionId: $interactionId,
            );
        } catch (Throwable $exception) {
            Log::warning('Unable to answer Telegram callback query', [
                'bot_key' => $botKey,
                'exception_class' => $exception::class,
            ]);
        }

        $message = $callback['message'] ?? null;
        $from = $callback['from'] ?? null;

        if (! is_array($message) || ! is_array($from)) {
            return;
        }

        if (($from['is_bot'] ?? null) !== false) {
            return;
        }

        $chat = $message['chat'] ?? null;

        if (! is_array($chat) || ($chat['type'] ?? null) !== 'private') {
            return;
        }

        $telegramId = $from['id'] ?? null;
        $chatId = $chat['id'] ?? null;
        $messageId = $message['message_id'] ?? null;
        $action = $callback['data'] ?? null;

        if (
            ! is_int($telegramId)
            || $telegramId <= 0
            || ! is_int($chatId)
            || $chatId <= 0
            || ! is_int($messageId)
            || $messageId <= 0
            || ! is_string($action)
        ) {
            return;
        }

        if (
            $action === ''
            || strlen($action) > 64
        ) {
            return;
        }

        $result = $this->commandHandler->callback(
            platform: MessengerPlatform::Telegram,
            botKey: $botKey,
            externalId: (string) $telegramId,
            action: $action,
        );

        if ($result['edit'] ?? false) {
            $this->editResult(
                botKey: $botKey,
                chatId: $chatId,
                messageId: $messageId,
                result: $result,
            );

            return;
        }

        $this->sendResult($botKey, $chatId, $result);
    }

    /**
     * Отправить результат обработки.
     */
    private function sendResult(
        string $botKey,
        int $chatId,
        array $result,
    ): void {
        $text = $result['text'] ?? null;

        if (! is_string($text) || $text === '') {
            return;
        }

        $options = [];

        $keyboard = $this->getKeyboard($result['keyboard'] ?? null);

        if ($keyboard !== null) {
            $options['reply_markup'] = $keyboard;
        }

        $this->telegram->sendMessage(
            botKey: $botKey,
            recipientId: (string) $chatId,
            text: $text,
            options: $options,
        );
    }

    /**
     * Редактировать существующее сообщение.
     */
    private function editResult(
        string $botKey,
        int $chatId,
        int $messageId,
        array $result,
    ): void {
        $text = $result['text'] ?? null;

        if (! is_string($text) || $text === '') {
            return;
        }

        $keyboard = $this->getKeyboard($result['keyboard'] ?? null);

        $this->telegram->editMessage(
            botKey: $botKey,
            recipientId: (string) $chatId,
            messageId: (string) $messageId,
            text: $text,
            options: [
                'reply_markup' => $keyboard ?? [
                    'inline_keyboard' => [],
                ],
            ],
        );
    }

    /**
     * Получить клавиатуру по её идентификатору.
     */
    private function getKeyboard(mixed $name): ?array
    {
        if (! is_string($name)) {
            return null;
        }

        return match ($name) {
            'main' => TelegramKeyboard::main(),
            'settings' => TelegramKeyboard::settings(),
            'back' => TelegramKeyboard::back(),
            'confirm_logout' => TelegramKeyboard::confirm('logout'),
            'auth' => TelegramKeyboard::auth(),
            default => null,
        };
    }
}
