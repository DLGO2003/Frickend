<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TrackingStatus;
use App\Livewire\Library\LibraryIndex;
use App\Models\User;
use App\Models\UserMediaTracking;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class LibraryTest extends TestCase
{
    use RefreshDatabase;

    private User $daniel;

    protected function setUp(): void
    {
        parent::setUp();

        (new DatabaseSeeder())->run();

        $this->daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();
    }

    public function test_la_pagina_de_biblioteca_carga_correctamente(): void
    {
        $this->actingAs($this->daniel)
            ->get(route('library'))
            ->assertOk()
            ->assertSee('Biblioteca')
            ->assertSee('Películas')
            ->assertSee('Series')
            ->assertSee('Videojuegos');
    }

    public function test_filtra_por_pilares_y_estados(): void
    {
        $component = Livewire::actingAs($this->daniel)
            ->test(LibraryIndex::class)
            ->assertSee('Dune: Part Two')
            ->assertDontSee('The Last of Us')
            ->assertDontSee('Elden Ring');

        // Películas -> Lista de deseos
        $component->call('setStatusFilter', 'planned')
            ->assertSee('Dune: Messiah')
            ->assertDontSee('Dune: Part Two');

        // Series -> En progreso
        $component->call('setPillar', 'tv')
            ->assertSee('The Last of Us')
            ->assertSee('Breaking Bad')
            ->call('setStatusFilter', 'in_progress')
            ->assertSee('The Last of Us')
            ->assertDontSee('Breaking Bad');

        // Videojuegos -> Jugando / Jugados / Lista de deseos
        $component->call('setPillar', 'game')
            ->assertSee('Elden Ring')
            ->assertSee('Hades')
            ->assertSee('Grand Theft Auto VI')
            ->call('setStatusFilter', 'in_progress')
            ->assertSee('Elden Ring')
            ->assertDontSee('Grand Theft Auto VI');
    }

    public function test_puede_cambiar_estado_de_peliculas_y_videojuegos(): void
    {
        $duneMessiah = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->whereHas('mediaItem', fn ($q) => $q->where('title', 'Dune: Messiah'))
            ->firstOrFail();

        Livewire::actingAs($this->daniel)
            ->test(LibraryIndex::class)
            ->call('markStatus', $duneMessiah->id, 'completed')
            ->assertDispatched('toast')
            ->assertDispatched('tracking-updated');

        $this->assertSame(TrackingStatus::Completed, $duneMessiah->refresh()->status);

        $gta6 = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->whereHas('mediaItem', fn ($q) => $q->where('title', 'Grand Theft Auto VI'))
            ->firstOrFail();

        Livewire::actingAs($this->daniel)
            ->test(LibraryIndex::class)
            ->call('setPillar', 'game')
            ->call('markStatus', $gta6->id, 'in_progress')
            ->assertDispatched('toast');

        $this->assertSame(TrackingStatus::InProgress, $gta6->refresh()->status);

        Livewire::actingAs($this->daniel)
            ->test(LibraryIndex::class)
            ->call('setPillar', 'game')
            ->call('markStatus', $gta6->id, 'completed');

        $this->assertSame(TrackingStatus::Completed, $gta6->refresh()->status);
    }

    public function test_puede_quitar_un_titulo_de_la_biblioteca(): void
    {
        $duneMessiah = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->whereHas('mediaItem', fn ($q) => $q->where('title', 'Dune: Messiah'))
            ->firstOrFail();

        Livewire::actingAs($this->daniel)
            ->test(LibraryIndex::class)
            ->call('removeFromLibrary', $duneMessiah->id)
            ->assertDispatched('toast');

        $this->assertNull(UserMediaTracking::query()->find($duneMessiah->id));
    }

    public function test_no_puede_modificar_trackings_de_otro_usuario(): void
    {
        $ana = User::query()->where('email', 'ana@frickend.test')->firstOrFail();
        $anaTracking = UserMediaTracking::query()->where('user_id', $ana->id)->firstOrFail();
        $originalStatus = $anaTracking->status;

        Livewire::actingAs($this->daniel)
            ->test(LibraryIndex::class)
            ->call('markStatus', $anaTracking->id, 'planned');

        $this->assertSame($originalStatus, $anaTracking->refresh()->status);
    }

    public function test_filtra_por_genero_ordena_y_pagina_en_biblioteca(): void
    {
        // Filtro por género en películas (Animación solo aplica a Spider-Verse en el seeder).
        Livewire::actingAs($this->daniel)
            ->test(LibraryIndex::class)
            ->set('genreFilter', 'Animación')
            ->assertSee('Spider-Man: Across the Spider-Verse')
            ->assertDontSee('Dune: Part Two')
            ->assertDontSee('Interstellar');

        // Ordenamiento alfabético + paginación (2 por página).
        $component = Livewire::actingAs($this->daniel)
            ->test(LibraryIndex::class)
            ->set('sortBy', 'title')
            ->set('perPage', 2)
            ->assertSee('Avengers: Doomsday')
            ->assertSee('Blade Runner 2049')
            ->assertDontSee('Interstellar')
            ->assertSee('Siguiente');

        $component->call('nextPage')
            ->assertSee('Dune: Messiah')
            ->assertSee('Dune: Part Two');
    }
}
