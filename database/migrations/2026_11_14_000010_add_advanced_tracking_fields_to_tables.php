<?php

declare(strict_types=1);

use App\Enums\TrackingStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migración puente (Fase 2.5): extiende el esquema de la Fase 1 sin tocarla.
 *
 *  - media_items:          + release_date (Radar Semanal), + series_status.
 *  - user_media_tracking:  + 'dismissed' en status, + minutes_consumed
 *                          (Estadísticas), + context_note (Pausa Inteligente).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_items', function (Blueprint $table): void {
            $table->date('release_date')->nullable()->after('release_year')->index();
            $table->string('series_status', 50)->nullable()->after('aired_episodes_count');
        });

        Schema::table('user_media_tracking', function (Blueprint $table): void {
            $table->unsignedInteger('minutes_consumed')->default(0)->after('hours_played');
            $table->string('context_note', 500)->nullable()->after('custom_poster_path');
        });

        // Ampliar un ENUM de MySQL exige redeclarar la lista completa.
        // La lista se genera desde TrackingStatus::values() para que PHP y BD
        // nunca diverjan. En SQLite (tests) no aplica: no tipifica ENUM.
        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE user_media_tracking MODIFY status ENUM(' . $this->enumLiteral() . ') NOT NULL'
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE user_media_tracking MODIFY status ENUM('planned','in_progress','up_to_date',"
                . "'completed','completed_100','paused','dropped') NOT NULL"
            );
        }

        Schema::table('user_media_tracking', function (Blueprint $table): void {
            $table->dropColumn(['minutes_consumed', 'context_note']);
        });

        Schema::table('media_items', function (Blueprint $table): void {
            $table->dropColumn(['release_date', 'series_status']);
        });
    }

    private function enumLiteral(): string
    {
        return implode(', ', array_map(
            static fn (string $value): string => "'{$value}'",
            TrackingStatus::values(),
        ));
    }
};
