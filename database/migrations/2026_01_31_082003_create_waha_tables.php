<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Users
        |--------------------------------------------------------------------------
        */
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            $table->string('name')->nullable();
            $table->string('phone', 20)->nullable()->unique();

            // WhatsApp / WAHA specific
            $table->string('whatsapp_jid')->nullable()->unique(); // 9477xxxx@s.whatsapp.net
            $table->boolean('is_bot')->default(false);

            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | Chats
        |--------------------------------------------------------------------------
        */
        Schema::create('chats', function (Blueprint $table) {
            $table->id();

            $table->enum('type', ['private', 'group'])->default('private');

            // Group-specific
            $table->string('group_jid')->nullable()->unique();
            $table->timestamp('last_message_at')->nullable();

            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | Chat Participants
        |--------------------------------------------------------------------------
        */
        Schema::create('chat_participants', function (Blueprint $table) {
            $table->id();

            $table->foreignId('chat_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->enum('role', ['member', 'admin'])->default('member');

            $table->timestamp('last_read_at')->nullable();
            $table->boolean('is_muted')->default(false);

            $table->timestamps();

            $table->unique(['chat_id', 'user_id']);
        });

        /*
        |--------------------------------------------------------------------------
        | Messages
        |--------------------------------------------------------------------------
        */
        Schema::create('messages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('chat_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('sender_id')
                ->nullable()
                ->constrained('users');

            $table->foreignId('receiver_id')
                ->nullable()
                ->constrained('users');

            // Message content
            $table->text('body')->nullable();

            $table->enum('type', [
                'text',
                'image',
                'video',
                'audio',
                'document',
                'location',
                'contact',
                'system'
            ])->default('text');

            // Media support
            $table->string('media_url')->nullable();
            $table->json('media_meta')->nullable();

            // WAHA delivery state
            $table->enum('status', [
                'pending',
                'sent',
                'delivered',
                'read',
                'failed'
            ])->default('pending');

            // WAHA message reference
            $table->string('waha_message_id')->nullable()->index();
            $table->string('sent_at')->nullable();

            $table->timestamps();

            // Performance indexes
            $table->index(['chat_id', 'created_at']);
            $table->index('sender_id');
            $table->index('status');
        });

        /*
        |--------------------------------------------------------------------------
        | WAHA Webhook Logs
        |--------------------------------------------------------------------------
        */
        Schema::create('waha_webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event');
            $table->json('payload');
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | Message Failures
        |--------------------------------------------------------------------------
        */
        Schema::create('message_failures', function (Blueprint $table) {
            $table->id();

            $table->foreignId('message_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->text('error');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Drop in reverse order (important)
        Schema::dropIfExists('message_failures');
        Schema::dropIfExists('waha_webhook_logs');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('chat_participants');
        Schema::dropIfExists('chats');
        Schema::dropIfExists('users');
    }
};
