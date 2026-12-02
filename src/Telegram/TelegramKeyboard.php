<?php

namespace Tao309\MessengerBot\Telegram;

use InvalidArgumentException;

class TelegramKeyboard
{
    // Главное меню.
    public static function main(): array
    {
        return [
            'inline_keyboard' => [
                [
                    [
                        'text' => '👤 Мой профиль',
                        'callback_data' => 'profile',
                    ],
                    [
                        'text' => '📦 Мои товары',
                        'callback_data' => 'products',
                    ],
                ],
                [
                    [
                        'text' => '📊 Статистика',
                        'callback_data' => 'statistics',
                    ],
                    [
                        'text' => '⚙️ Настройки',
                        'callback_data' => 'settings',
                    ],
                ],
            ],
        ];
    }

    // Меню настроек.
    public static function settings(): array
    {
        return [
            'inline_keyboard' => [
                [
                    [
                        'text' => '🔐 Отвязать аккаунт',
                        'callback_data' => 'logout',
                    ],
                ],
                [
                    [
                        'text' => '⬅️ Назад',
                        'callback_data' => 'main',
                    ],
                ],
            ],
        ];
    }

    // Кнопка возврата.
    public static function back(): array
    {
        return [
            'inline_keyboard' => [
                [
                    [
                        'text' => '⬅️ Назад',
                        'callback_data' => 'main',
                    ],
                ],
            ],
        ];
    }

    // Клавиатура подтверждения.
    public static function confirm(string $action): array
    {
        if (! in_array($action, ['logout'], true)) {
            throw new InvalidArgumentException(
                "Unsupported confirmation action [{$action}]."
            );
        }

        return [
            'inline_keyboard' => [
                [
                    [
                        'text' => 'Да',
                        'callback_data' => 'confirm_' . $action,
                    ],
                    [
                        'text' => 'Нет',
                        'callback_data' => 'cancel_' . $action,
                    ],
                ],
            ],
        ];
    }

    public static function auth(): array
    {
        return [
            'inline_keyboard' => [
                [
                    [
                        'text' => '🔑 Ввести токен',
                        'callback_data' => 'auth',
                    ],
                ],
                [
                    [
                        'text' => '⬅️ Назад',
                        'callback_data' => 'cancel_auth',
                    ],
                ],
            ],
        ];
    }
}
