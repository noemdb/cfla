<?php

namespace Tests\Unit\Profesor;

use App\Livewire\Profesor\Activity\ActivityForm;
use App\Livewire\Profesor\Activity\IndexComponent;
use App\Models\app\Academy\Activity;
use Tests\TestCase;

class ActivityFormParseTeachingTest extends TestCase
{
    private function makeForm(): ActivityForm
    {
        return new ActivityForm(new IndexComponent, 'activityForm');
    }

    public function test_round_trip_canonical_teaching_preserves_full_text(): void
    {
        $start = str_repeat('Motivación inicial con diálogo abierto y preguntas generadoras. ', 60);
        $content = str_repeat('Desarrollo didáctico colaborativo en estaciones de trabajo. ', 120);
        $end = str_repeat('Cierre con metacognición y transferencia a la vida cotidiana. ', 50);

        $activity = new Activity([
            'teaching' => 'INICIO: '.trim($start).' DESARROLLO: '.trim($content).' CIERRE: '.trim($end),
        ]);

        $form = $this->makeForm();
        $form->fillFromModel($activity);

        $this->assertSame(trim($start), $form->teachingStart);
        $this->assertSame(trim($content), $form->teachingContent);
        $this->assertSame(trim($end), $form->teachingEnd);
        $this->assertSame($activity->teaching, $form->composeTeaching());
    }

    public function test_preserves_prefix_when_only_cierre_marker_exists(): void
    {
        $activity = new Activity([
            'teaching' => 'LLUVIA DE IDEAS. PREGUNTAS INICIALES PARA ACTIVAR EL CONOCIMIENTO PREVIO. CIERRE: REFLEXIÓN FINAL.',
        ]);

        $form = $this->makeForm();
        $form->fillFromModel($activity);

        $this->assertSame(
            'LLUVIA DE IDEAS. PREGUNTAS INICIALES PARA ACTIVAR EL CONOCIMIENTO PREVIO.',
            $form->teachingStart
        );
        $this->assertNull($form->teachingContent);
        $this->assertSame('REFLEXIÓN FINAL.', $form->teachingEnd);
    }

    public function test_preserves_prefix_when_start_has_different_heading_or_typo(): void
    {
        $activity = new Activity([
            'teaching' => "ORACIÓN: CANTO INICIAL. PREGUNTA DETONANTE.\nDESARROLLO: TRABAJO POR ESTACIONES.\nCIERRE: SÍNTESIS.",
        ]);

        $form = $this->makeForm();
        $form->fillFromModel($activity);

        $this->assertSame('ORACIÓN: CANTO INICIAL. PREGUNTA DETONANTE.', $form->teachingStart);
        $this->assertSame('TRABAJO POR ESTACIONES.', $form->teachingContent);
        $this->assertSame('SÍNTESIS.', $form->teachingEnd);
    }

    public function test_handles_mixed_case_markers_without_dropping_sections(): void
    {
        $activity = new Activity([
            'teaching' => 'Inicio: Exploración de saberes. DESARROLLO: Construcción guiada. cierre: Conclusiones.',
        ]);

        $form = $this->makeForm();
        $form->fillFromModel($activity);

        $this->assertSame('Exploración de saberes.', $form->teachingStart);
        $this->assertSame('Construcción guiada.', $form->teachingContent);
        $this->assertSame('Conclusiones.', $form->teachingEnd);
    }

    public function test_preserves_text_before_inicio_marker(): void
    {
        $activity = new Activity([
            'teaching' => 'Nota introductoria. INICIO: Saludo. DESARROLLO: Práctica. CIERRE: Evaluación.',
        ]);

        $form = $this->makeForm();
        $form->fillFromModel($activity);

        $this->assertSame("Nota introductoria.\nSaludo.", $form->teachingStart);
        $this->assertSame('Práctica.', $form->teachingContent);
        $this->assertSame('Evaluación.', $form->teachingEnd);
    }

    public function test_legacy_teaching_without_markers_falls_back_to_development(): void
    {
        $activity = new Activity([
            'teaching' => 'Actividad pedagógica completa sin marcadores de sección.',
        ]);

        $form = $this->makeForm();
        $form->fillFromModel($activity);

        $this->assertNull($form->teachingStart);
        $this->assertSame('Actividad pedagógica completa sin marcadores de sección.', $form->teachingContent);
        $this->assertNull($form->teachingEnd);
    }
}
