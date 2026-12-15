<?php

declare(strict_types=1);

use App\Enums\CustomListType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_lists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->enum('type', CustomListType::values())->default(CustomListType::Standard->value);
            $table->boolean('sync_progress')->default(false); // co-op: propaga progreso
            $table->boolean('is_public')->default(false);
            $table->string('cover_poster_path', 500)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'name']);
            $table->index(['user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_lists');
    }
};
