<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Media\MediaDetailModal;
use App\Models\MediaItem;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

final class MediaDetailModalTest extends TestCase
{
    use RefreshDatabase;

    private User $daniel;

    protected function setUp(): void
    {
        parent::setUp();

        (new DatabaseSeeder())->run();

        $this->daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();
    }

    public function test_muestra_descripcion_y_generos_de_un_titulo_local(): void
    {
        $dune = MediaItem::query()->where('title', 'Dune: Part Two')->firstOrFail();

        Livewire::actingAs($this->daniel)
            ->test(MediaDetailModal::class)
            ->dispatch('open-media-detail', mediaItemId: $dune->id)
            ->assertSet('open', true)
            ->assertSee('Dune: Part Two')
            ->assertSee('Ciencia ficción')
            ->assertSee('Aventura')
            ->assertSee('Paul Atreides se une a los fremen')
            ->call('close')
            ->assertSet('open', false);
    }

    public function test_muestra_descripcion_y_generos_de_un_videojuego_local(): void
    {
        $elden = MediaItem::query()->where('title', 'Elden Ring')->firstOrFail();

        Livewire::actingAs($this->daniel)
            ->test(MediaDetailModal::class)
            ->dispatch('open-media-detail', mediaItemId: $elden->id)
            ->assertSet('open', true)
            ->assertSee('Elden Ring')
            ->assertSee('Rol de acción')
            ->assertSee('FromSoftware')
            ->assertSee('Tierras Intermedias');
    }

    public function test_carga_generos_y_sinopsis_en_vivo_desde_preview_sin_persistir(): void
    {
        config(['services.tmdb.read_token' => 'token-fake']);

        Http::fake(function (Request $request) {
            $url = (string) $request->url();

            if (str_contains($url, '/movie/550/watch/providers')) {
                return Http::response(['results' => []]);
            }

            if (str_contains($url, '/movie/550')) {
                return Http::response([
                    'id' => 550,
                    'title' => 'El club de la lucha',
                    'release_date' => '1999-10-15',
                    'runtime' => 139,
                    'overview' => 'Un oficinista insomne funda un club secreto.',
                    'tagline' => 'No hables del club.',
                    'genres' => [
                        ['id' => 18, 'name' => 'Drama'],
                        ['id' => 53, 'name' => 'Suspense'],
                    ],
                ]);
            }

            return Http::response([], 404);
        });

        $preview = [
            'type' => 'movie',
            'external_id' => '550',
            'title' => 'El club de la lucha',
            'release_year' => 1999,
            'poster_url' => null,
            'backdrop_url' => null,
            'overview' => null,
        ];

        Livewire::actingAs($this->daniel)
            ->test(MediaDetailModal::class)
            ->dispatch('open-media-detail', preview: $preview)
            ->assertSet('open', true)
            ->assertSee('El club de la lucha')
            ->assertSee('Drama')
            ->assertSee('Suspense')
            ->assertSee('Un oficinista insomne funda un club secreto.');

        // Lazy caching respetado: ver detalles no inserta en media_items.
        $this->assertNull(MediaItem::query()->where('external_id', '550')->first());
    }

    public function test_puede_calificar_elegir_plataforma_y_cambiar_estado_desde_el_modal(): void
    {
        $elden = MediaItem::query()->where('title', 'Elden Ring')->firstOrFail();

        $component = Livewire::actingAs($this->daniel)
            ->test(MediaDetailModal::class)
            ->dispatch('open-media-detail', mediaItemId: $elden->id)
            ->call('rate', 8)
            ->assertDispatched('toast')
            ->assertDispatched('tracking-updated')
            ->call('savePlatform', 'Steam Deck')
            ->assertDispatched('toast')
            ->set('userNote', 'Jefe final de Leyndell')
            ->call('saveNote')
            ->assertDispatched('toast')
            ->call('setStatus', 'completed')
            ->assertDispatched('toast');

        $tracking = \App\Models\UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->where('media_item_id', $elden->id)
            ->firstOrFail();

        $this->assertSame(8, $tracking->rating);
        $this->assertSame('Steam Deck', $tracking->platform_used);
        $this->assertSame('Jefe final de Leyndell', $tracking->context_note);
        $this->assertSame(\App\Enums\TrackingStatus::Completed, $tracking->status);

        // Volver a pulsar la misma nota la elimina.
        $component->call('rate', 8);
        $this->assertNull($tracking->refresh()->rating);
    }

    public function test_puede_agregar_y_quitar_un_titulo_de_una_lista_desde_el_modal(): void
    {
        $dune = MediaItem::query()->where('title', 'Dune: Part Two')->firstOrFail();

        $list = \App\Models\CustomList::query()->create([
            'user_id' => $this->daniel->id,
            'name' => 'Favoritas Sci-Fi',
            'type' => \App\Enums\CustomListType::Standard,
        ]);

        $component = Livewire::actingAs($this->daniel)
            ->test(MediaDetailModal::class)
            ->dispatch('open-media-detail', mediaItemId: $dune->id)
            ->assertSee('Agregar a una lista')
            ->assertSee('Favoritas Sci-Fi')
            ->call('toggleList', $list->id)
            ->assertDispatched('toast');

        $this->assertTrue(
            \App\Models\CustomListItem::query()
                ->where('custom_list_id', $list->id)
                ->where('media_item_id', $dune->id)
                ->exists()
        );

        // Volver a pulsar la lista quita el título.
        $component->call('toggleList', $list->id)
            ->assertDispatched('toast');

        $this->assertFalse(
            \App\Models\CustomListItem::query()
                ->where('custom_list_id', $list->id)
                ->where('media_item_id', $dune->id)
                ->exists()
        );
    }
}
