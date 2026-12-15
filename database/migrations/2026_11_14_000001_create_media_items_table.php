<?php

declare(strict_types=1);

use App\Enums\MediaType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_items', function (Blueprint $table): void {
            $table->id();
            $table->enum('type', MediaType::values());
            $table->string('external_id', 64);
            $table->string('title', 255);
            $table->unsignedSmallInteger('release_year')->nullable();
            $table->string('poster_path', 500)->nullable();
            $table->string('backdrop_path', 500)->nullable();
            $table->char('dominant_color', 7)->default('#1e293b');
            $table->unsignedInteger('total_runtime_min')->nullable();
            $table->unsignedInteger('aired_episodes_count')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['type', 'external_id']);
            $table->index('release_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_items');
    }
};
