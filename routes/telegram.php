<?php

use Illuminate\Support\Facades\Route;
use Tao309\MessengerBot\Telegram\TelegramWebhookController;

Route::middleware(config('messenger-bot.routes.middleware', ['api']))
    ->prefix('messenger')
    ->post('telegram/{bot_key}/webhook', TelegramWebhookController::class)
    ->where('bot_key', '[a-zA-Z0-9_-]+')
    ->name('messenger-bot.telegram.webhook');
