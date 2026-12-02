# Messenger Bot

Laravel-пакет для интеграции с несколькими мессенджерами: Telegram и VK.

Пакет предоставляет инфраструктуру для работы с несколькими ботами одновременно: отправку сообщений, обработку webhook-событий, проверку подлинности запросов и защиту от повторной обработки событий.

Бизнес-логика приложения — авторизация пользователей, обработка команд и работа с моделями — реализуется в основном Laravel-проекте.

## Возможности

- Поддержка Telegram и VK.
- Одновременная работа с несколькими ботами.
- Индивидуальная конфигурация каждого бота.
- Отправка и редактирование сообщений Telegram.
- Ответы на callback-запросы Telegram.
- Отправка сообщений и получение профилей пользователей VK.
- Обработка входящих webhook-событий.
- Проверка секретов webhook.
- Обработка запроса подтверждения сервера VK.
- Защита от повторной и параллельной обработки событий.
- Повторная обработка неудачных webhook-событий.
- Ограничение частоты запросов.
- Клавиатуры Telegram и VK.
- Разделение состояния, событий и ограничений по платформе и `bot_key`.
- Возможность подключения собственной бизнес-логики через интерфейс `MessengerHandlerInterface`.

## Требования

- PHP 8.3+
- Laravel 12
- PDO и поддерживаемая Laravel СУБД
- Cache store с поддержкой блокировок для корректной работы механизмов конкурентного доступа.

Для production с несколькими экземплярами приложения рекомендуется использовать Redis или другой общий cache store с поддержкой блокировок.

## Установка

Установите пакет через Composer:

```bash
composer require tao309/laravel-messenger-bot
```

Laravel автоматически обнаружит Service Provider пакета.

Опубликуйте конфигурацию:

```bash
php artisan vendor:publish --tag=messenger-bot-config
```

Выполните миграции:

```bash
php artisan migrate
```

Пакет автоматически подключает миграцию таблицы `messenger_webhook_events`, используемой для хранения информации об обработанных webhook-событиях.

## Конфигурация

Основной конфигурационный файл:

```text
config/messenger-bot.php
```

Пример конфигурации:

```php
<?php

use Tao309\MessengerBot\Enums\MessengerPlatform;

return [
    'bots' => [
        'books_telegram' => [
            'platform' => MessengerPlatform::Telegram->value,
            'enabled' => true,

            'token' => env('TELEGRAM_BOT_TOKEN'),
            'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        ],

        'books_vk' => [
            'platform' => MessengerPlatform::Vk->value,
            'enabled' => true,

            'token' => env('VK_API_TOKEN'),
            'secret_key' => env('VK_SECRET_KEY'),
            'confirmation_token' => env('VK_CONFIRMATION_TOKEN'),
            'group_id' => env('VK_GROUP_ID'),
        ],
    ],

    'http' => [
        'timeout' => 10,
        'connect_timeout' => 3,
    ],

    'webhook' => [
        'lock_timeout_minutes' => 10,

        'rate_limit' => [
            'max_attempts' => 60,
            'decay_seconds' => 60,
        ],
    ],

    'rate_limit' => [
        'messages' => [
            'max_attempts' => 10,
            'decay_seconds' => 60,
        ],

        'token_attempts' => [
            'max_attempts' => 3,
            'decay_seconds' => 3600,
        ],
    ],

    'routes' => [
        'enabled' => true,
        'middleware' => [
            'api',
        ],
    ],
];
```

### Переменные окружения

Добавьте в `.env`:

```dotenv
TELEGRAM_BOT_TOKEN=
TELEGRAM_WEBHOOK_SECRET=

VK_API_TOKEN=
VK_SECRET_KEY=
VK_CONFIRMATION_TOKEN=
VK_GROUP_ID=
```

### Параметры конфигурации

| Параметр | Назначение |
|---|---|
| `bots` | Список зарегистрированных ботов |
| `bots.*.platform` | Платформа: `telegram`, `vk` |
| `bots.*.enabled` | Включение или отключение бота |
| `bots.*.token` | Токен API бота |
| `bots.*.webhook_secret` | Секрет Telegram webhook |
| `bots.*.secret_key` | Секрет VK Callback API |
| `bots.*.confirmation_token` | Строка подтверждения VK |
| `bots.*.group_id` | Идентификатор группы VK |
| `http.timeout` | Таймаут HTTP-запроса |
| `http.connect_timeout` | Таймаут подключения |
| `webhook.lock_timeout_minutes` | Время жизни блокировки webhook-события |
| `webhook.rate_limit.max_attempts` | Максимум webhook-запросов |
| `webhook.rate_limit.decay_seconds` | Период ограничения webhook-запросов |
| `rate_limit.messages.max_attempts` | Максимум пользовательских сообщений |
| `rate_limit.messages.decay_seconds` | Период ограничения сообщений |
| `rate_limit.token_attempts.max_attempts` | Максимум попыток ввода API-токена |
| `rate_limit.token_attempts.decay_seconds` | Период ограничения попыток ввода токена |
| `routes.enabled` | Включение или отключение маршрутов пакета |
| `routes.middleware` | Middleware маршрутов |

`bot_key` — уникальный идентификатор бота в конфигурации. Он используется для разделения данных, webhook-событий, состояния и ограничений разных ботов.

Для каждого бота необходимо указать платформу и соответствующие ей параметры подключения. Отключённые боты не должны использоваться для обработки запросов и отправки сообщений.

## Webhook

Пакет автоматически регистрирует маршруты, если `routes.enabled` установлен в `true`.

### Telegram

Маршрут:

```text
POST /messenger/telegram/{bot_key}/webhook
```

Пример:

```text
https://example.com/messenger/telegram/books_telegram/webhook
```

Для Telegram необходимо настроить webhook с использованием секретного токена.

Пакет проверяет заголовок:

```text
X-Telegram-Bot-Api-Secret-Token
```

Значение заголовка должно совпадать с `webhook_secret` соответствующего бота.

### VK

Маршрут:

```text
POST /messenger/vk/{bot_key}/webhook
```

Пример:

```text
https://example.com/messenger/vk/books_vk/webhook
```

Для настройки VK Callback API необходимо указать:

- URL сервера;
- секретный ключ;
- строку подтверждения сервера;
- идентификатор группы VK.

Пакет обрабатывает запрос подтверждения сервера и входящие события VK Callback API.

При подтверждении сервера проверяется `group_id`, после чего возвращается `confirmation_token`.

Для обычных входящих событий проверяется секретный ключ из поля `secret`, а также идентификатор группы.

### Формат URL

`bot_key` передаётся непосредственно в URL и должен соответствовать формату:

```text
[a-zA-Z0-9_-]+
```

## Использование Telegram

Для работы с Telegram используется `TelegramMessengerInterface`.

### Отправка сообщения

```php
use Tao309\MessengerBot\Contracts\TelegramMessengerInterface;

class NotificationService
{
    public function __construct(
        private TelegramMessengerInterface $telegram,
    ) {}

    public function send(
        string $botKey,
        string $chatId,
        string $message,
    ): array {
        return $this->telegram->sendMessage(
            $botKey,
            $chatId,
            $message,
        );
    }
}
```

### Редактирование сообщения

```php
$this->telegram->editMessage(
    botKey: 'books_telegram',
    recipientId: $chatId,
    messageId: $messageId,
    text: 'Обновлённое сообщение',
);
```

### Ответ на callback-запрос

```php
$this->telegram->answerInteraction(
    botKey: 'books_telegram',
    interactionId: $callbackQueryId,
    text: 'Готово',
    alert: false,
);
```

### Методы интерфейса

```php
sendMessage(
    string $botKey,
    string $recipientId,
    string $text,
    array $options = [],
): array;

editMessage(
    string $botKey,
    string $recipientId,
    string $messageId,
    string $text,
    array $options = [],
): array;

answerInteraction(
    string $botKey,
    string $interactionId,
    ?string $text = null,
    bool $alert = false,
): void;
```

Дополнительные параметры Telegram API можно передавать через `$options`.

## Использование VK

Для работы с VK используется `VkMessengerClientInterface`.

### Отправка сообщения

```php
use Tao309\MessengerBot\Contracts\VkMessengerClientInterface;

class NotificationService
{
    public function __construct(
        private VkMessengerClientInterface $vk,
    ) {}

    public function send(
        string $botKey,
        string $userId,
        string $message,
    ): void {
        $this->vk->sendMessage(
            $botKey,
            $userId,
            $message,
        );
    }
}
```

### Отправка сообщения с клавиатурой

```php
$this->vk->sendMessage(
    botKey: 'books_vk',
    recipientId: $userId,
    message: 'Выберите действие',
    keyboard: [
        'one_time' => false,
        'inline' => false,
        'buttons' => [
            [
                [
                    'action' => [
                        'type' => 'text',
                        'label' => 'Профиль',
                    ],
                    'color' => 'secondary',
                ],
            ],
        ],
    ],
);
```

### Получение профиля пользователя

```php
$user = $this->vk->getUser(
    botKey: 'books_vk',
    userId: $userId,
);
```

Метод возвращает массив с данными пользователя VK.

### Методы интерфейса

```php
sendMessage(
    string $botKey,
    string $recipientId,
    string $message,
    ?array $keyboard = null,
): void;

getUser(
    string $botKey,
    string $userId,
): array;
```

Для VK API используется версия `5.199`.

## Подключение собственной бизнес-логики

Пакет не содержит бизнес-логику приложения.

Обработка команд, авторизация пользователей, работа с API-токенами и моделями реализуются в основном Laravel-проекте.

Для интеграции используется `MessengerHandlerInterface`.

### Реализация интерфейса

```php
use Tao309\MessengerBot\Contracts\MessengerHandlerInterface;
use Tao309\MessengerBot\Enums\MessengerPlatform;

class MessengerCommandHandler implements MessengerHandlerInterface
{
    public function message(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
        string $text,
        array $profile = [],
    ): array {
        // Обработка входящего сообщения.
    }

    public function callback(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
        string $action,
    ): array {
        // Обработка callback-действия.
    }

    public function isAwaitingToken(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): bool {
        // Проверка состояния пользователя.
    }
}
```

### Регистрация обработчика

Зарегистрируйте реализацию в `AppServiceProvider`:

```php
use App\Services\Messengers\MessengerCommandHandler;
use Tao309\MessengerBot\Contracts\MessengerHandlerInterface;

public function register(): void
{
    $this->app->bind(
        MessengerHandlerInterface::class,
        MessengerCommandHandler::class,
    );
}
```

Таким образом, пакет отвечает за взаимодействие с API мессенджеров и инфраструктуру обработки webhook, а приложение — за бизнес-логику.

## Защита от повторной обработки событий

Для каждого webhook-события создаётся запись в таблице `messenger_webhook_events`.

Уникальность события определяется комбинацией:

```text
platform + bot_key + event_id
```

Возможные статусы:

| Статус | Значение |
|---|---|
| `processing` | Событие обрабатывается |
| `processed` | Событие успешно обработано |
| `failed` | При обработке произошла ошибка |

Если событие уже успешно обработано или обрабатывается другим worker, повторный запрос не запускает обработчик параллельно.

Если обработка завершилась ошибкой или блокировка устарела, пакет позволяет повторить обработку события.

Механизм обеспечивает защиту от повторной и параллельной обработки одного события, но не гарантирует exactly-once выполнение внешних операций.

Критичные операции приложения должны дополнительно учитывать идемпотентность.

## Ограничение запросов

Пакет использует три независимых механизма ограничения:

- входящие webhook-запросы;
- сообщения пользователей;
- попытки ввода API-токена.

Ключи ограничений учитывают платформу, `bot_key` и идентификатор пользователя, поэтому разные боты не влияют друг на друга.

Для production с несколькими экземплярами приложения рекомендуется использовать Redis или другой общий cache store с поддержкой блокировок.

## Отключение маршрутов

Если маршруты пакета не нужны, установите:

```php
'routes' => [
    'enabled' => false,
    'middleware' => ['api'],
],
```

Это отключит загрузку маршрутов пакета. Загрузка миграций управляется Service Provider отдельно.

## Лицензия

MIT License.
