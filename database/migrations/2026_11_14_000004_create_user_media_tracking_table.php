<?php

declare(strict_types=1);

use App\Enums\TrackingStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_media_tracking', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('media_item_id')
                ->constrained('media_items')
                ->cascadeOnDelete();
            $table->enum('status', TrackingStatus::values());
            $table->decimal('progress_percent', 5, 2)->default(0);
            $table->smallInteger('current_season')->default(1);
            $table->smallInteger('current_episode')->default(0);
            $table->decimal('hours_played', 6, 1)->default(0);
            $table->string('platform_used', 50)->nullable();
            $table->tinyInteger('rating')->nullable();
            $table->smallInteger('rewatch_count')->default(0);
            $table->string('custom_poster_path', 500)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_interacted_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'media_item_id']);
        });

        // Índice descendente nativo de MySQL 8 para la consulta caliente del
        // dashboard "Continuar viendo / jugando".
        DB::statement(
            'CREATE INDEX user_media_tracking_user_status_interacted_idx '
            . 'ON user_media_tracking (user_id, status, last_interacted_at DESC)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('user_media_tracking');
    }
};
