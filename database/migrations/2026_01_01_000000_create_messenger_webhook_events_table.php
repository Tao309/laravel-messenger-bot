<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messenger_webhook_events', function (Blueprint $table) {
            $table->id();

            $table->string('platform', 32);
            $table->string('bot_key', 100);
            $table->string('event_id', 128);

            $table->string('status', 20)
                ->default('processing')
                ->comment('processing, processed, failed');

            $table->unsignedInteger('attempts')
                ->default(1)
                ->comment('Количество попыток обработки события');

            $table->timestamp('locked_at')->nullable();

            $table->timestamp('processed_at')->nullable();

            $table->uuid('lock_token')->nullable();

            $table->text('last_error')->nullable();

            $table->timestamps();

            $table->unique(
                ['platform', 'bot_key', 'event_id'],
                'messenger_webhook_events_platform_bot_event_unique',
            );

            $table->index(
                ['status', 'locked_at'],
                'messenger_webhook_events_status_locked_index',
            );

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messenger_webhook_events');
    }
};
