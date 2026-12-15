<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Dashboard\ContextNotes;
use App\Models\User;
use App\Models\UserMediaTracking;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class ContextNotesTest extends TestCase
{
    use RefreshDatabase;

    private User $daniel;

    protected function setUp(): void
    {
        parent::setUp();

        (new DatabaseSeeder())->run();

        $this->daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();
    }

    public function test_lista_las_notas_de_retorno_existentes(): void
    {
        Livewire::actingAs($this->daniel)
            ->test(ContextNotes::class)
            ->assertSee('Me quedé en el jefe del cap 4')
            ->assertSee('Minuto 24:10')
            ->assertSee('The Last of Us');
    }

    public function test_editar_y_guardar_una_nota(): void
    {
        $tracking = $this->hollowKnightTracking();

        Livewire::actingAs($this->daniel)
            ->test(ContextNotes::class)
            ->call('edit', $tracking->id)
            ->set('editingDraft', 'Retomar por el Coliseo con la build rápida')
            ->call('save')
            ->assertDispatched('toast')
            ->assertDispatched('tracking-updated');

        $tracking->refresh();
        $this->assertSame('Retomar por el Coliseo con la build rápida', $tracking->context_note);
    }

    public function test_valida_la_longitud_maxima_de_la_nota(): void
    {
        $tracking = $this->hollowKnightTracking();

        Livewire::actingAs($this->daniel)
            ->test(ContextNotes::class)
            ->call('edit', $tracking->id)
            ->set('editingDraft', str_repeat('a', 501))
            ->call('save')
            ->assertHasErrors(['editingDraft']);

        $tracking->refresh();
        $this->assertNotSame(str_repeat('a', 501), $tracking->context_note);
    }

    public function test_eliminar_una_nota(): void
    {
        $tracking = $this->hollowKnightTracking();

        Livewire::actingAs($this->daniel)
            ->test(ContextNotes::class)
            ->call('clear', $tracking->id)
            ->assertDispatched('toast');

        $tracking->refresh();
        $this->assertNull($tracking->context_note);
    }

    public function test_no_se_pueden_editar_notas_ajenas(): void
    {
        $ana = User::query()->where('email', 'ana@frickend.test')->firstOrFail();

        $anaTracking = UserMediaTracking::query()
            ->where('user_id', $ana->id)
            ->whereNotNull('context_note')
            ->firstOrFail();

        Livewire::actingAs($this->daniel)
            ->test(ContextNotes::class)
            ->call('edit', $anaTracking->id)
            ->set('editingDraft', 'Manipulación ajena')
            ->call('save');

        $anaTracking->refresh();
        $this->assertNotSame('Manipulación ajena', $anaTracking->context_note);
    }

    private function hollowKnightTracking(): UserMediaTracking
    {
        return UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->whereHas('mediaItem', fn ($query) => $query->where('title', 'Hollow Knight'))
            ->firstOrFail();
    }
}
