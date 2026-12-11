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

        $canonical = "INICIO: ".trim($start)."\n\nDESARROLLO: ".trim($content)."\n\nCIERRE: ".trim($end);
        $activity = new Activity(['teaching' => $canonical]);

        $form = $this->makeForm();
        $form->fillFromModel($activity);

        $this->assertSame(trim($start), $form->teachingStart);
        $this->assertSame(trim($content), $form->teachingContent);
        $this->assertSame(trim($end), $form->teachingEnd);
        $this->assertSame($canonical, $form->composeTeaching());
    }

    public function test_legacy_single_space_teaching_parses_and_normalizes_to_block_separator(): void
    {
        $activity = new Activity([
            'teaching' => 'INICIO: Saludo inicial. DESARROLLO: Trabajo en equipo. CIERRE: Reflexión final.',
        ]);

        $form = $this->makeForm();
        $form->fillFromModel($activity);

        $this->assertSame('Saludo inicial.', $form->teachingStart);
        $this->assertSame('Trabajo en equipo.', $form->teachingContent);
        $this->assertSame('Reflexión final.', $form->teachingEnd);
        $this->assertSame(
            "INICIO: Saludo inicial.\n\nDESARROLLO: Trabajo en equipo.\n\nCIERRE: Reflexión final.",
            $form->composeTeaching()
        );
    }

    public function test_inline_marker_word_inside_content_does_not_corrupt_canonical_sections(): void
    {
        $start = 'Objetivo del DESARROLLO: activar saberes previos sobre la célula.';
        $content = "Explicación guiada.\nActividad de CIERRE: preparar resumen en cuaderno.";
        $end = 'Plenaria final y preguntas de metacognición.';

        $form = $this->makeForm();
        $form->teachingStart = $start;
        $form->teachingContent = $content;
        $form->teachingEnd = $end;

        $composed = $form->composeTeaching();
        $activity = new Activity(['teaching' => $composed]);

        // 1) Modo estricto (PDFs, Planificación, LMS, tarjetas)
        $strict = $activity->getTeachingSections();
        $this->assertSame($start, $strict['INICIO']);
        $this->assertSame($content, $strict['DESARROLLO']);
        $this->assertSame($end, $strict['CIERRE']);

        // 2) Modo edición (ActivityForm)
        $reloaded = $this->makeForm();
        $reloaded->fillFromModel($activity);
        $this->assertSame($start, $reloaded->teachingStart);
        $this->assertSame($content, $reloaded->teachingContent);
        $this->assertSame($end, $reloaded->teachingEnd);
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

    public function test_first_tab_with_error_resolves_expected_tab(): void
    {
        $this->assertSame('teaching', ActivityForm::firstTabWithError(['activityForm.observations', 'activityForm.topic']));
        $this->assertSame('general', ActivityForm::firstTabWithError(['activityForm.finicial', 'activityForm.topic']));
        $this->assertSame('content', ActivityForm::firstTabWithError(['activityForm.references']));
        $this->assertNull(ActivityForm::firstTabWithError([]));
    }

    public function test_rules_enforce_max_limits_for_text_columns(): void
    {
        $rules = $this->makeForm()->rules();
        $maxText = (string) ActivityForm::MAX_TEXT_FIELD_LENGTH;
        $maxTeaching = (string) ActivityForm::MAX_TEACHING_LENGTH;

        $this->assertStringContainsString("max:{$maxTeaching}", $rules['teaching']);
        foreach (['topic', 'thematic', 'references', 'learning', 'observations', 'description'] as $field) {
            $this->assertStringContainsString("max:{$maxText}", $rules[$field], "Campo {$field} debe validar max:{$maxText}");
        }
    }
}
