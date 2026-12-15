<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seasons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('media_item_id')
                ->constrained('media_items')
                ->cascadeOnDelete();
            $table->smallInteger('season_number')->default(0); // 0 = especiales
            $table->string('name', 255)->nullable();
            $table->smallInteger('episode_count')->default(0);
            $table->date('air_date')->nullable();
            $table->timestamps();

            $table->unique(['media_item_id', 'season_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seasons');
    }
};
