<?php

namespace Tests\Feature\Planning;

use App\Livewire\Planning\Pevaluacion\IndexComponent;
use App\Models\app\Academy\Asignatura;
use App\Models\app\Academy\Grado;
use App\Models\app\Academy\GrupoEstable;
use App\Models\app\Academy\Lapso;
use App\Models\app\Academy\Peducativo;
use App\Models\app\Academy\Pensum;
use App\Models\app\Academy\Pestudio;
use App\Models\app\Academy\Pevaluacion;
use App\Models\app\Academy\Profesor;
use App\Models\app\Academy\Seccion;
use App\Models\User;
use App\Services\Planning\PevaluacionReplicateService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class PevaluacionReplicateTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @return array<string, mixed>
     */
    private function makeFixture(Lapso $lapso, array $overrides = []): array
    {
        $pestudio = $overrides['pestudio'] ?? Pestudio::factory()->create([
            'peducativo_id' => Peducativo::factory(),
            'status_active' => 'true',
            'planning_module' => $overrides['planning_module'] ?? true,
        ]);

        $grado = $overrides['grado'] ?? Grado::factory()->create([
            'pestudio_id' => $pestudio->id,
            'status_active' => 'true',
        ]);

        $seccion = $overrides['seccion'] ?? Seccion::factory()->create([
            'grado_id' => $grado->id,
            'status_active' => 'true',
        ]);

        $asignatura = Asignatura::factory()->create([
            'pestudio_id' => $pestudio->id,
            'name' => $overrides['asignatura_name'] ?? 'ASIG-'.uniqid(),
        ]);

        $pensum = $overrides['pensum'] ?? Pensum::factory()->create([
            'pestudio_id' => $pestudio->id,
            'grado_id' => $grado->id,
            'asignatura_id' => $asignatura->id,
            'status_active' => $overrides['pensum_active'] ?? true,
        ]);

        $profesor = $overrides['profesor'] ?? Profesor::factory()->create([
            'status_active' => 'true',
        ]);

        $pevaluacion = Pevaluacion::create([
            'profesor_id' => $profesor->id,
            'pensum_id' => $pensum->id,
            'seccion_id' => $seccion->id,
            'lapso_id' => $lapso->id,
            'grupo_estable_id' => $overrides['grupo_estable_id'] ?? null,
            'nota_type' => $overrides['nota_type'] ?? 'PROMEDIADA',
            'status_official' => true,
            'status_note_report' => true,
            'objetivo' => $overrides['objetivo'] ?? 'Objetivo M1',
            'description' => $overrides['description'] ?? 'Descripción M1',
            'observations' => $overrides['observations'] ?? 'Observaciones M1',
            'category' => $overrides['category'] ?? 'Categoría M1',
        ]);

        return compact('pestudio', 'grado', 'seccion', 'asignatura', 'pensum', 'profesor', 'pevaluacion');
    }

    public function test_service_replicates_idempotently_and_respects_options(): void
    {
        $lapso1 = Lapso::factory()->create();
        $lapso2 = Lapso::factory()->create();

        $active = $this->makeFixture($lapso1);
        $inactivePensum = $this->makeFixture($lapso1, [
            'pestudio' => $active['pestudio'],
            'grado' => $active['grado'],
            'seccion' => $active['seccion'],
            'pensum_active' => false,
        ]);

        $service = app(PevaluacionReplicateService::class);

        $first = $service->replicate([
            'from_lapso_id' => $lapso1->id,
            'to_lapso_id' => $lapso2->id,
            'pestudio_id' => $active['pestudio']->id,
            'only_active_pensum' => true,
            'copy_descriptions' => false,
        ]);

        $this->assertSame(1, $first['created']);
        $this->assertSame(0, $first['updated']);
        $this->assertSame(0, $first['skipped']);

        $replicated = Pevaluacion::where('lapso_id', $lapso2->id)
            ->where('pensum_id', $active['pensum']->id)
            ->where('seccion_id', $active['seccion']->id)
            ->first();

        $this->assertNotNull($replicated);
        $this->assertSame($active['profesor']->id, $replicated->profesor_id);
        $this->assertNull($replicated->objetivo);
        $this->assertNull($replicated->description);

        $this->assertDatabaseMissing('pevaluacions', [
            'lapso_id' => $lapso2->id,
            'pensum_id' => $inactivePensum['pensum']->id,
        ]);

        // Segunda corrida: idempotente (omitida)
        $second = $service->replicate([
            'from_lapso_id' => $lapso1->id,
            'to_lapso_id' => $lapso2->id,
            'pestudio_id' => $active['pestudio']->id,
            'only_active_pensum' => true,
        ]);

        $this->assertSame(0, $second['created']);
        $this->assertSame(1, $second['skipped']);
    }

    public function test_service_updates_profesor_on_conflict_when_configured(): void
    {
        $lapso1 = Lapso::factory()->create();
        $lapso2 = Lapso::factory()->create();

        $src = $this->makeFixture($lapso1);
        $otherProfesor = Profesor::factory()->create(['status_active' => 'true']);

        $existingTarget = Pevaluacion::create([
            'profesor_id' => $otherProfesor->id,
            'pensum_id' => $src['pensum']->id,
            'seccion_id' => $src['seccion']->id,
            'lapso_id' => $lapso2->id,
        ]);

        $service = app(PevaluacionReplicateService::class);
        $result = $service->replicate([
            'from_lapso_id' => $lapso1->id,
            'to_lapso_id' => $lapso2->id,
            'pestudio_id' => $src['pestudio']->id,
            'on_conflict' => PevaluacionReplicateService::CONFLICT_UPDATE_PROFESOR,
        ]);

        $this->assertSame(0, $result['created']);
        $this->assertSame(1, $result['updated']);
        $this->assertSame($src['profesor']->id, $existingTarget->fresh()->profesor_id);
    }

    public function test_service_respects_grupo_estable_in_composite_uniqueness(): void
    {
        $lapso1 = Lapso::factory()->create();
        $lapso2 = Lapso::factory()->create();
        $ge1 = GrupoEstable::create(['name' => 'GE-A-'.uniqid(), 'status_active' => true]);
        $ge2 = GrupoEstable::create(['name' => 'GE-B-'.uniqid(), 'status_active' => true]);

        $first = $this->makeFixture($lapso1, ['grupo_estable_id' => $ge1->id]);
        $this->makeFixture($lapso1, [
            'pestudio' => $first['pestudio'],
            'grado' => $first['grado'],
            'seccion' => $first['seccion'],
            'pensum' => $first['pensum'],
            'grupo_estable_id' => $ge2->id,
        ]);

        $result = app(PevaluacionReplicateService::class)->replicate([
            'from_lapso_id' => $lapso1->id,
            'to_lapso_id' => $lapso2->id,
            'pestudio_id' => $first['pestudio']->id,
        ]);

        $this->assertSame(2, $result['created']);
    }

    public function test_artisan_command_dry_run_and_force(): void
    {
        $lapso1 = Lapso::factory()->create();
        $lapso2 = Lapso::factory()->create();
        $fixture = $this->makeFixture($lapso1);

        $this->artisan('pevaluacion:replicate', [
            '--from-lapso' => $lapso1->id,
            '--to-lapso' => $lapso2->id,
            '--pestudio' => $fixture['pestudio']->id,
            '--dry-run' => true,
        ])->assertSuccessful();

        $this->assertDatabaseMissing('pevaluacions', [
            'lapso_id' => $lapso2->id,
            'pensum_id' => $fixture['pensum']->id,
        ]);

        $this->artisan('pevaluacion:replicate', [
            '--from-lapso' => $lapso1->id,
            '--to-lapso' => $lapso2->id,
            '--pestudio' => $fixture['pestudio']->id,
            '--force' => true,
        ])->assertSuccessful();

        $this->assertDatabaseHas('pevaluacions', [
            'lapso_id' => $lapso2->id,
            'pensum_id' => $fixture['pensum']->id,
            'seccion_id' => $fixture['seccion']->id,
            'profesor_id' => $fixture['profesor']->id,
        ]);
    }

    public function test_livewire_wizard_replicates_selected_pevaluacions(): void
    {
        $planner = User::factory()->create(['is_planner' => true]);
        $lapso1 = Lapso::factory()->create();
        $lapso2 = Lapso::factory()->create();

        $itemA = $this->makeFixture($lapso1, ['asignatura_name' => 'MAT-A-'.uniqid()]);
        $itemB = $this->makeFixture($lapso1, [
            'pestudio' => $itemA['pestudio'],
            'grado' => $itemA['grado'],
            'seccion' => $itemA['seccion'],
            'asignatura_name' => 'FIS-B-'.uniqid(),
        ]);

        Livewire::actingAs($planner)
            ->test(IndexComponent::class)
            ->assertSee('Replicar Carga')
            ->call('openReplicateWizard')
            ->assertSet('modeReplicate', true)
            ->assertSet('repStep', 1)
            ->set('repFromLapsoId', $lapso1->id)
            ->set('repToLapsoId', $lapso2->id)
            ->set('repPestudioId', $itemA['pestudio']->id)
            ->call('repGoToStep', 2)
            ->assertSet('repStep', 2)
            ->set('repCopyObjetivo', true)
            ->set('repCopyCategory', true)
            ->call('loadReplicatePreview')
            ->assertSet('repStep', 3)
            ->assertCount('repSelectedIds', 2)
            // Deseleccionar itemB y verificar que solo se replica itemA
            ->set('repSelectedIds', [$itemA['pevaluacion']->id])
            // Sin confirmación debe fallar validación
            ->call('runReplicate')
            ->assertHasErrors(['repConfirm'])
            ->set('repConfirm', true)
            ->call('runReplicate')
            ->assertSet('repStep', 4)
            ->assertSet('repResult.created', 1)
            ->assertSet('repResult.skipped', 1)
            ->call('viewReplicatedTargetLapso')
            ->assertSet('modeReplicate', false)
            ->assertSet('filter_lapso', (string) $lapso2->id);

        $this->assertDatabaseHas('pevaluacions', [
            'lapso_id' => $lapso2->id,
            'pensum_id' => $itemA['pensum']->id,
            'seccion_id' => $itemA['seccion']->id,
            'objetivo' => 'Objetivo M1',
            'description' => null,
            'observations' => null,
            'category' => 'Categoría M1',
        ]);

        $this->assertDatabaseMissing('pevaluacions', [
            'lapso_id' => $lapso2->id,
            'pensum_id' => $itemB['pensum']->id,
            'seccion_id' => $itemB['seccion']->id,
        ]);
    }
}
