<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CustomListType;
use App\Enums\MediaType;
use App\Enums\TrackingStatus;
use App\Livewire\Lists\ListsDetail;
use App\Livewire\Lists\ListsIndex;
use App\Livewire\Notifications\NotificationBell;
use App\Models\CustomList;
use App\Models\CustomListCollaborator;
use App\Models\CustomListItem;
use App\Models\Episode;
use App\Models\MediaItem;
use App\Models\Season;
use App\Models\User;
use App\Models\UserMediaTracking;
use App\Models\UserNotification;
use App\Services\Tracking\TrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class CoopSharedListsAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $daniel;

    private User $cami;

    protected function setUp(): void
    {
        parent::setUp();

        $this->daniel = User::factory()->create([
            'name' => 'Daniel Gutiérrez',
            'email' => 'daniel@coop.test',
        ]);

        $this->cami = User::factory()->create([
            'name' => 'Cami López',
            'email' => 'cami@coop.test',
        ]);
    }

    public function test_crear_lista_compartida_envia_invitacion_y_rechazarla_no_crea_la_lista(): void
    {
        // Crear lista Co-op exige correo de colaborador.
        Livewire::actingAs($this->daniel)
            ->test(ListsIndex::class)
            ->set('name', 'Ver con Cami')
            ->set('type', CustomListType::Coop->value)
            ->call('create')
            ->assertHasErrors(['collaboratorEmail']);

        // Al indicar correo válido, envía notificación a la campana de Cami.
        Livewire::actingAs($this->daniel)
            ->test(ListsIndex::class)
            ->set('name', 'Ver con Cami')
            ->set('type', CustomListType::Coop->value)
            ->set('collaboratorEmail', $this->cami->email)
            ->call('create')
            ->assertHasNoErrors()
            ->assertDispatched('toast');

        $list = CustomList::query()->where('name', 'Ver con Cami')->firstOrFail();
        $this->assertTrue($list->isPendingActivation());

        // Cami aún no puede ver la lista antes de aceptar.
        $this->actingAs($this->cami)->get(route('lists.show', $list))->assertNotFound();

        $invite = UserNotification::query()
            ->where('user_id', $this->cami->id)
            ->where('type', UserNotification::TYPE_COOP_INVITATION)
            ->firstOrFail();

        // Cami rechaza la invitación -> la lista compartida se elimina y Daniel recibe aviso.
        Livewire::actingAs($this->cami)
            ->test(NotificationBell::class)
            ->assertSee('Ver con Cami')
            ->call('declineInvitation', $invite->id)
            ->assertDispatched('toast');

        $this->assertNull(CustomList::query()->find($list->id));
        $this->assertTrue(
            UserNotification::query()
                ->where('user_id', $this->daniel->id)
                ->where('type', UserNotification::TYPE_COOP_DECLINED)
                ->exists()
        );
    }

    public function test_aceptar_invitacion_activa_lista_permite_reordenar_y_notifica_consenso(): void
    {
        Livewire::actingAs($this->daniel)
            ->test(ListsIndex::class)
            ->set('name', 'Noche de Cine')
            ->set('type', CustomListType::Coop->value)
            ->set('collaboratorEmail', $this->cami->email)
            ->call('create')
            ->assertHasNoErrors();

        $list = CustomList::query()->where('name', 'Noche de Cine')->firstOrFail();
        $invite = UserNotification::query()
            ->where('user_id', $this->cami->id)
            ->where('type', UserNotification::TYPE_COOP_INVITATION)
            ->firstOrFail();

        // Cami acepta desde la campana.
        Livewire::actingAs($this->cami)
            ->test(NotificationBell::class)
            ->call('acceptInvitation', $invite->id)
            ->assertDispatched('toast');

        $this->assertFalse($list->refresh()->isPendingActivation());
        $this->assertSame(
            CustomListCollaborator::STATUS_ACCEPTED,
            $list->collaboratorRecords()->where('user_id', $this->cami->id)->value('status'),
        );

        // Creamos 2 películas en la lista para probar reordenamiento por Cami y progreso por consenso.
        $movie1 = MediaItem::query()->create([
            'type' => MediaType::Movie,
            'external_id' => '9101',
            'title' => 'Dune',
            'total_runtime_min' => 155,
        ]);
        $movie2 = MediaItem::query()->create([
            'type' => MediaType::Movie,
            'external_id' => '9102',
            'title' => 'Interstellar',
            'total_runtime_min' => 169,
        ]);

        $item1 = CustomListItem::query()->create([
            'custom_list_id' => $list->id,
            'media_item_id' => $movie1->id,
            'position' => 10,
            'added_by' => $this->daniel->id,
        ]);
        $item2 = CustomListItem::query()->create([
            'custom_list_id' => $list->id,
            'media_item_id' => $movie2->id,
            'position' => 20,
            'added_by' => $this->daniel->id,
        ]);

        // Cami (colaboradora) puede reordenar los títulos y Daniel recibe notificación.
        Livewire::actingAs($this->cami)
            ->test(ListsDetail::class, ['list' => $list])
            ->call('moveUp', $item2->id);

        $this->assertSame(10, (int) $item2->refresh()->position);
        $this->assertSame(20, (int) $item1->refresh()->position);
        $this->assertTrue(
            UserNotification::query()
                ->where('user_id', $this->daniel->id)
                ->where('type', UserNotification::TYPE_COOP_LIST_UPDATED)
                ->exists()
        );

        // Daniel marca Dune como vista y califica con 9.
        $trackingService = app(TrackingService::class);
        $trackingService->changeStatus($this->daniel, $movie1, TrackingStatus::Completed);
        $trackingService->setRating($this->daniel, $movie1, 9);

        // NO sobrescribe el tracking de Cami y envía notificación a la campana de Cami.
        $this->assertNull(
            UserMediaTracking::query()
                ->where('user_id', $this->cami->id)
                ->where('media_item_id', $movie1->id)
                ->first()
        );
        $this->assertTrue(
            UserNotification::query()
                ->where('user_id', $this->cami->id)
                ->where('type', UserNotification::TYPE_COOP_PROGRESS)
                ->where('media_item_id', $movie1->id)
                ->exists()
        );

        // En el detalle de la lista, Dune aparece como parcial (1/2) y NO completada por todos.
        Livewire::actingAs($this->daniel)
            ->test(ListsDetail::class, ['list' => $list])
            ->assertSee('1/2 lo marcaron visto')
            ->assertDontSee('Completado por todos');

        // Ahora Cami también marca Dune como vista y pone su propia calificación (7).
        $trackingService->changeStatus($this->cami, $movie1, TrackingStatus::Completed);
        $trackingService->setRating($this->cami, $movie1, 7);

        Livewire::actingAs($this->daniel)
            ->test(ListsDetail::class, ['list' => $list])
            ->assertSee('Completado por todos')
            ->assertSee('★9')
            ->assertSee('★7');
    }

    public function test_series_en_lista_compartida_muestran_consenso_y_progreso_parcial_por_capitulo(): void
    {
        $list = CustomList::query()->create([
            'user_id' => $this->daniel->id,
            'name' => 'Series Juntos',
            'type' => CustomListType::Coop,
            'sync_progress' => true,
        ]);

        $list->collaboratorRecords()->create([
            'user_id' => $this->cami->id,
            'role' => \App\Enums\CollaboratorRole::Editor,
            'status' => CustomListCollaborator::STATUS_ACCEPTED,
            'invited_by' => $this->daniel->id,
            'responded_at' => now(),
        ]);

        $series = MediaItem::query()->create([
            'type' => MediaType::Tv,
            'external_id' => '9201',
            'title' => 'Dark',
            'aired_episodes_count' => 3,
        ]);

        $season = Season::query()->create([
            'media_item_id' => $series->id,
            'season_number' => 1,
            'name' => 'Temporada 1',
            'episode_count' => 3,
        ]);

        $ep1 = Episode::query()->create([
            'media_item_id' => $series->id,
            'season_id' => $season->id,
            'season_number' => 1,
            'episode_number' => 1,
            'title' => 'Secretos',
            'air_date' => now()->subYear()->toDateString(),
        ]);
        $ep2 = Episode::query()->create([
            'media_item_id' => $series->id,
            'season_id' => $season->id,
            'season_number' => 1,
            'episode_number' => 2,
            'title' => 'Mentiras',
            'air_date' => now()->subYear()->toDateString(),
        ]);
        Episode::query()->create([
            'media_item_id' => $series->id,
            'season_id' => $season->id,
            'season_number' => 1,
            'episode_number' => 3,
            'title' => 'Pasado y presente',
            'air_date' => now()->subYear()->toDateString(),
        ]);

        CustomListItem::query()->create([
            'custom_list_id' => $list->id,
            'media_item_id' => $series->id,
            'position' => 10,
            'added_by' => $this->daniel->id,
        ]);

        $trackingService = app(TrackingService::class);
        // Daniel vio ep1 y ep2 (2/3); Cami solo vio ep1 (1/3).
        $trackingService->markEpisodeWatched($this->daniel, $series, $ep1);
        $trackingService->markEpisodeWatched($this->daniel, $series, $ep2);
        $trackingService->markEpisodeWatched($this->cami, $series, $ep1);

        Livewire::actingAs($this->daniel)
            ->test(ListsDetail::class, ['list' => $list])
            ->assertSee('Consenso:')
            ->assertSee('1/3')
            ->assertSee('Al menos 1 vio: 2/3');
    }
}
