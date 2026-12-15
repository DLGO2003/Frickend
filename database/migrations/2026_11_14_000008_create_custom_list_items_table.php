<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_list_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('custom_list_id')
                ->constrained('custom_lists')
                ->cascadeOnDelete();
            $table->foreignId('media_item_id')
                ->constrained('media_items')
                ->cascadeOnDelete();
            $table->smallInteger('season_number')->nullable(); // sagas: entrada por temporada
            $table->unsignedInteger('position')->default(0);    // orden cronológico
            $table->foreignId('added_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            // Nombre explícito: el generado por defecto excede 64 caracteres.
            $table->unique(
                ['custom_list_id', 'media_item_id', 'season_number'],
                'custom_list_items_unique_entry',
            );
            $table->index(['custom_list_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_list_items');
    }
};
