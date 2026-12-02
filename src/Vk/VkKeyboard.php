<?php

namespace Tao309\MessengerBot\Vk;

class VkKeyboard
{
    private const string COLOR_SECONDARY = 'secondary';

    private const string COLOR_PRIMARY = 'primary';

    private const string COLOR_NEGATIVE = 'negative';

    public function main(): array
    {
        return [
            'one_time' => false,
            'inline' => false,
            'buttons' => [
                [
                    $this->button('Профиль'),
                    $this->button('Товары'),
                ],
                [
                    $this->button('Статистика'),
                    $this->button('Настройки'),
                ],
            ],
        ];
    }

    public function back(): array
    {
        return [
            'one_time' => false,
            'buttons' => [
                [
                    $this->button('Назад'),
                ],
            ],
            'inline' => false,
        ];
    }

    public function settings(): array
    {
        return [
            'one_time' => false,
            'buttons' => [
                [
                    $this->button('Сменить API-токен', self::COLOR_PRIMARY),
                ],
                [
                    $this->button('Отвязать аккаунт', self::COLOR_NEGATIVE),
                ],
                [
                    $this->button('Назад'),
                ],
            ],
            'inline' => false,
        ];
    }

    public function confirmLogout(): array
    {
        return [
            'one_time' => false,
            'buttons' => [
                [
                    $this->button('Да, отвязать', self::COLOR_NEGATIVE),
                    $this->button('Отмена'),
                ],
            ],
            'inline' => false,
        ];
    }

    public function auth(): array
    {
        return [
            'one_time' => false,
            'inline' => false,
            'buttons' => [
                [
                    $this->button('Назад'),
                ],
            ],
        ];
    }

    private function button(
        string $label,
        string $color = self::COLOR_SECONDARY,
    ): array {
        return [
            'action' => [
                'type' => 'text',
                'label' => $label,
            ],
            'color' => $color,
        ];
    }
}
