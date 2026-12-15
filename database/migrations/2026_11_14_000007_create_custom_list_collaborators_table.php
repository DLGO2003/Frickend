<?php

declare(strict_types=1);

use App\Enums\CollaboratorRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_list_collaborators', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('custom_list_id')
                ->constrained('custom_lists')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->enum('role', CollaboratorRole::values())->default(CollaboratorRole::Editor->value);
            $table->timestamps();

            $table->unique(['custom_list_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_list_collaborators');
    }
};
