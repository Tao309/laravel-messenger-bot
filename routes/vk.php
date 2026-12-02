<?php

use Illuminate\Support\Facades\Route;
use Tao309\MessengerBot\Vk\VkWebhookController;

Route::middleware(config('messenger-bot.routes.middleware', ['api']))
    ->prefix('messenger')
    ->post('vk/{bot_key}/webhook', VkWebhookController::class)
    ->where('bot_key', '[a-zA-Z0-9_-]+')
    ->name('messenger-bot.vk.webhook');
