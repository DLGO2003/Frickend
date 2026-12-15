<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CollaboratorRole;
use App\Enums\CustomListType;
use App\Livewire\Lists\ListsDetail;
use App\Livewire\Lists\ListsIndex;
use App\Models\CustomList;
use App\Models\CustomListItem;
use App\Models\MediaItem;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class ListsTest extends TestCase
{
    use RefreshDatabase;

    private User $daniel;

    protected function setUp(): void
    {
        parent::setUp();

        (new DatabaseSeeder())->run();

        $this->daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();
    }

    public function test_crear_lista_estandar(): void
    {
        Livewire::actingAs($this->daniel)
            ->test(ListsIndex::class)
            ->set('name', 'Maratón de invierno')
            ->call('create')
            ->assertHasNoErrors()
            ->assertDispatched('toast');

        $list = CustomList::query()->where('name', 'Maratón de invierno')->firstOrFail();

        $this->assertSame(CustomListType::Standard, $list->type);
        $this->assertFalse($list->sync_progress);
    }

    public function test_nombre_duplicado_falla_validacion(): void
    {
        CustomList::query()->create([
            'user_id' => $this->daniel->id,
            'name' => 'Cine de autor',
            'type' => CustomListType::Standard,
        ]);

        Livewire::actingAs($this->daniel)
            ->test(ListsIndex::class)
            ->set('name', 'Cine de autor')
            ->call('create')
            ->assertHasErrors(['name']);
    }

    public function test_el_indice_muestra_listas_publicas_de_otros(): void
    {
        $ana = User::query()->where('email', 'ana@frickend.test')->firstOrFail();

        CustomList::query()->create([
            'user_id' => $ana->id,
            'name' => 'Favoritas de Ana',
            'type' => CustomListType::Standard,
            'is_public' => true,
        ]);

        Livewire::actingAs($this->daniel)
            ->test(ListsIndex::class)
            ->assertSee('Favoritas de Ana');
    }

    public function test_anadir_y_duplicar_titulos_en_una_lista(): void
    {
        $list = $this->makeList(CustomListType::Standard);
        $tlou = MediaItem::query()->where('title', 'The Last of Us')->firstOrFail();

        $component = Livewire::actingAs($this->daniel)
            ->test(ListsDetail::class, ['list' => $list])
            ->set('newItemId', $tlou->id)
            ->call('addItem')
            ->assertDispatched('toast');

        $this->assertSame(1, CustomListItem::query()->where('custom_list_id', $list->id)->count());
        $this->assertSame(10, (int) CustomListItem::query()->where('custom_list_id', $list->id)->value('position'));

        $component->set('newItemId', $tlou->id)->call('addItem');

        $this->assertSame(1, CustomListItem::query()->where('custom_list_id', $list->id)->count());
    }

    public function test_las_sagas_se_reordenan(): void
    {
        $list = $this->makeList(CustomListType::ChronologicalSaga);
        $tlou = MediaItem::query()->where('title', 'The Last of Us')->firstOrFail();
        $bb = MediaItem::query()->where('title', 'Breaking Bad')->firstOrFail();

        $first = CustomListItem::query()->create([
            'custom_list_id' => $list->id,
            'media_item_id' => $tlou->id,
            'position' => 10,
            'added_by' => $this->daniel->id,
        ]);

        $second = CustomListItem::query()->create([
            'custom_list_id' => $list->id,
            'media_item_id' => $bb->id,
            'position' => 20,
            'added_by' => $this->daniel->id,
        ]);

        Livewire::actingAs($this->daniel)
            ->test(ListsDetail::class, ['list' => $list])
            ->call('moveUp', $second->id);

        $this->assertSame(20, (int) $first->refresh()->position);
        $this->assertSame(10, (int) $second->refresh()->position);

        Livewire::actingAs($this->daniel)
            ->test(ListsDetail::class, ['list' => $list])
            ->call('moveDown', $second->id);

        $this->assertSame(10, (int) $first->refresh()->position);
        $this->assertSame(20, (int) $second->refresh()->position);
    }

    public function test_eliminar_titulo_de_la_lista(): void
    {
        $list = $this->makeList(CustomListType::Standard);
        $tlou = MediaItem::query()->where('title', 'The Last of Us')->firstOrFail();

        $item = CustomListItem::query()->create([
            'custom_list_id' => $list->id,
            'media_item_id' => $tlou->id,
            'position' => 10,
            'added_by' => $this->daniel->id,
        ]);

        Livewire::actingAs($this->daniel)
            ->test(ListsDetail::class, ['list' => $list])
            ->call('removeItem', $item->id);

        $this->assertSame(0, CustomListItem::query()->where('custom_list_id', $list->id)->count());
    }

    public function test_listas_coop_gestionan_colaboradores_y_sync(): void
    {
        $ana = User::query()->where('email', 'ana@frickend.test')->firstOrFail();
        $list = $this->makeList(CustomListType::Coop);

        $component = Livewire::actingAs($this->daniel)
            ->test(ListsDetail::class, ['list' => $list])
            ->call('toggleSync');

        $this->assertTrue($list->refresh()->sync_progress);

        $component
            ->set('collaboratorEmail', $ana->email)
            ->call('addCollaborator')
            ->assertDispatched('toast');

        $this->assertSame(
            CollaboratorRole::Editor,
            $list->collaboratorRecords()->where('user_id', $ana->id)->firstOrFail()->role,
        );

        $component->call('removeCollaborator', $ana->id);

        $this->assertSame(0, $list->collaboratorRecords()->where('user_id', $ana->id)->count());
    }

    public function test_un_usuario_sin_permisos_no_puede_modificar(): void
    {
        $ana = User::query()->where('email', 'ana@frickend.test')->firstOrFail();
        $list = $this->makeList(CustomListType::Standard);
        $list->is_public = true; // Ana puede VER la lista, pero no editarla.
        $list->save();

        $tlou = MediaItem::query()->where('title', 'The Last of Us')->firstOrFail();

        $item = CustomListItem::query()->create([
            'custom_list_id' => $list->id,
            'media_item_id' => $tlou->id,
            'position' => 10,
            'added_by' => $this->daniel->id,
        ]);

        Livewire::actingAs($ana)
            ->test(ListsDetail::class, ['list' => $list])
            ->call('removeItem', $item->id)
            ->assertDispatched('toast');

        $this->assertSame(1, CustomListItem::query()->where('custom_list_id', $list->id)->count());
    }

    public function test_la_visibilidad_de_las_listas_se_respeta(): void
    {
        $ana = User::query()->where('email', 'ana@frickend.test')->firstOrFail();

        $private = $this->makeList(CustomListType::Standard);
        $public = $this->makeList(CustomListType::Standard, 'Pública de Daniel');
        $public->is_public = true;
        $public->save();

        $this->actingAs($ana)->get(route('lists.show', $private->id))->assertNotFound();
        $this->actingAs($ana)->get(route('lists.show', $public->id))->assertOk();
    }

    public function test_borrar_lista_como_propietario(): void
    {
        $list = $this->makeList(CustomListType::Standard, 'Temporal');

        Livewire::actingAs($this->daniel)
            ->test(ListsIndex::class)
            ->call('delete', $list->id)
            ->assertDispatched('toast');

        $this->assertNull(CustomList::query()->find($list->id));
    }

    private function makeList(CustomListType $type, string $name = 'Lista de prueba'): CustomList
    {
        return CustomList::query()->create([
            'user_id' => $this->daniel->id,
            'name' => $name,
            'type' => $type,
            'sync_progress' => false,
        ]);
    }
}
