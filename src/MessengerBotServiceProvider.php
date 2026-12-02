<?php

namespace Tao309\MessengerBot;

use Illuminate\Support\ServiceProvider;
use Tao309\MessengerBot\Contracts\TelegramMessengerInterface;
use Tao309\MessengerBot\Contracts\VkMessengerClientInterface;
use Tao309\MessengerBot\Contracts\WebhookAuthenticatorInterface;
use Tao309\MessengerBot\Contracts\WebhookEventProcessorInterface;
use Tao309\MessengerBot\Telegram\TelegramService;
use Tao309\MessengerBot\Telegram\TelegramWebhookAuthenticator;
use Tao309\MessengerBot\Telegram\TelegramWebhookController;
use Tao309\MessengerBot\Vk\VkService;
use Tao309\MessengerBot\Vk\VkWebhookAuthenticator;
use Tao309\MessengerBot\Vk\VkWebhookController;
use Tao309\MessengerBot\Webhook\DatabaseWebhookEventProcessor;

class MessengerBotServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/messenger-bot.php',
            'messenger-bot',
        );

        $this->app->bind(
            WebhookEventProcessorInterface::class,
            DatabaseWebhookEventProcessor::class,
        );

        $this->app->bind(
            TelegramMessengerInterface::class,
            TelegramService::class,
        );

        $this->app->bind(
            VkMessengerClientInterface::class,
            VkService::class,
        );

        $this->app
            ->when(TelegramWebhookController::class)
            ->needs(WebhookAuthenticatorInterface::class)
            ->give(TelegramWebhookAuthenticator::class);

        $this->app
            ->when(VkWebhookController::class)
            ->needs(WebhookAuthenticatorInterface::class)
            ->give(VkWebhookAuthenticator::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/messenger-bot.php' => config_path('messenger-bot.php'),
        ], 'messenger-bot-config');

        $this->loadMigrationsFrom(
            __DIR__ . '/../database/migrations',
        );

        if (! config('messenger-bot.routes.enabled', true)) {
            return;
        }

        $this->loadRoutesFrom(
            __DIR__ . '/../routes/telegram.php',
        );

        $this->loadRoutesFrom(
            __DIR__ . '/../routes/vk.php',
        );
    }
}
