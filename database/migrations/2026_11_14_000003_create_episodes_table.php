<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('episodes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('media_item_id')
                ->constrained('media_items')
                ->cascadeOnDelete();
            $table->foreignId('season_id')
                ->constrained('seasons')
                ->cascadeOnDelete();
            $table->smallInteger('season_number');
            $table->smallInteger('episode_number');
            $table->string('title', 255)->nullable();
            $table->date('air_date')->nullable();
            $table->smallInteger('runtime_min')->nullable();
            $table->timestamps();

            $table->unique(['season_id', 'episode_number']);
            $table->index(['media_item_id', 'season_number', 'episode_number'], 'episodes_media_season_episode_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('episodes');
    }
};
