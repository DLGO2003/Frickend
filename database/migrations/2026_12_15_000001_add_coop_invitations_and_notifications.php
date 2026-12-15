<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reestructuración de listas compartidas (Co-op):
 *  - Estado de invitación (`pending` / `accepted`) en `custom_list_collaborators`.
 *  - Tabla `user_notifications` para la campana de notificaciones del navbar
 *    (invitaciones Co-op, respuestas y avisos de actividad de integrantes).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_list_collaborators', function (Blueprint $table): void {
            $table->string('status', 20)->default('accepted')->after('role');
            $table->foreignId('invited_by')
                ->nullable()
                ->after('status')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('responded_at')->nullable()->after('invited_by');

            $table->index(['user_id', 'status'], 'clc_user_status_idx');
        });

        Schema::create('user_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('custom_list_id')
                ->nullable()
                ->constrained('custom_lists')
                ->cascadeOnDelete();
            $table->foreignId('media_item_id')
                ->nullable()
                ->constrained('media_items')
                ->nullOnDelete();
            $table->string('type', 40);
            $table->string('title', 160);
            $table->string('body', 500);
            $table->string('action_url', 255)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at', 'created_at'], 'user_notifications_inbox_idx');
            $table->index(['custom_list_id', 'type'], 'user_notifications_list_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');

        Schema::table('custom_list_collaborators', function (Blueprint $table): void {
            $table->dropIndex('clc_user_status_idx');
            $table->dropConstrainedForeignId('invited_by');
            $table->dropColumn(['status', 'responded_at']);
        });
    }
};
