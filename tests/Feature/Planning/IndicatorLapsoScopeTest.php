<?php

namespace Tests\Feature\Planning;

use App\Livewire\Planning\Indicator\IndexComponent;
use App\Models\app\Academy\Activity;
use App\Models\app\Academy\Lapso;
use App\Models\app\Academy\Pevaluacion;
use App\Models\app\Instrument\DiagMain;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class IndicatorLapsoScopeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_kpi_cards_render_below_filters_and_scope_by_selected_lapso(): void
    {
        $lapsos = Lapso::orderBy('id')->take(2)->get();
        if ($lapsos->count() < 2) {
            $this->markTestSkipped('Se requieren al menos 2 lapsos en la base de datos.');
        }

        $admin = User::factory()->create(['is_admin' => true, 'is_planner' => true]);

        $component = Livewire::actingAs($admin)->test(IndexComponent::class);

        $html = $component->html();
        $diagPos = strpos($html, 'Diagnósticos');
        $flowPos = strpos($html, 'Flujo de Registros');
        $filtersPos = strpos($html, 'wire:model.live="selectedProfesorId"');
        $kpiPos = strpos($html, 'Profesores Activos');
        $mainTabsPos = strpos($html, 'Indicadores Principales');

        $this->assertNotFalse($diagPos);
        $this->assertNotFalse($flowPos);
        $this->assertNotFalse($filtersPos);
        $this->assertNotFalse($kpiPos);
        $this->assertNotFalse($mainTabsPos);
        $this->assertLessThan($flowPos, $diagPos, 'El indicador Diagnósticos debe permanecer arriba, antes de Flujo de Registros.');
        $this->assertStringContainsString('diag-card-participation-chart', $html);
        $this->assertIsArray($component->get('diagParticipationFlow'));
        $this->assertGreaterThan($filtersPos, $kpiPos, 'Los indicadores KPI del lapso deben renderizarse debajo de los filtros.');
        $this->assertLessThan($mainTabsPos, $kpiPos, 'Los indicadores KPI del lapso deben renderizarse antes de las pestañas principales.');

        $expectedGlobalDiagActive = DiagMain::where('active', true)->count();

        foreach ($lapsos as $lapso) {
            $component->set('selectedLapsoId', $lapso->id);

            $expectedActivities = Activity::whereHas('pevaluacion', fn ($q) => $q->where('lapso_id', $lapso->id))->count();
            $expectedApproved = Activity::where('status', true)
                ->whereHas('pevaluacion', fn ($q) => $q->where('lapso_id', $lapso->id))
                ->count();
            $expectedPevaluacions = Pevaluacion::where('lapso_id', $lapso->id)->count();
            $expectedLessons = Activity::withLmsContent()
                ->whereHas('pevaluacion', fn ($q) => $q->where('lapso_id', $lapso->id))
                ->count();

            $component
                ->assertSet('totalActivities', $expectedActivities)
                ->assertSet('activityApproved', $expectedApproved)
                ->assertSet('profesorPevaluacions', $expectedPevaluacions)
                ->assertSet('totalDiagActive', $expectedGlobalDiagActive)
                ->assertSet('lessonTotal', $expectedLessons);
        }
    }
}
