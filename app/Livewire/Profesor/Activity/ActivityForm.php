<?php

namespace App\Livewire\Profesor\Activity;

use App\Models\app\Academy\Activity;
use App\Support\TeachingFormatter;
use Livewire\Form;

class ActivityForm extends Form
{
    public const MAX_TEACHING_LENGTH = 30000;

    public const MAX_TEXT_FIELD_LENGTH = 16000;

    /** @var array<string, array<int, string>> Mapeo de pestaña => campos del formulario */
    public const TAB_FIELDS = [
        'teaching' => ['teachingStart', 'teachingContent', 'teachingEnd', 'teaching', 'observations'],
        'general' => ['finicial', 'ffinal', 'description', 'learning'],
        'content' => ['topic', 'thematic', 'references'],
    ];

    public ?string $finicial = null;

    public ?string $ffinal = null;

    public ?string $topic = null;

    public ?string $thematic = null;

    public ?string $references = null;

    /** @var string Almacena el campo completo concatenado (INICIO + DESARROLLO + CIERRE) */
    public ?string $teaching = null;

    /** @var string Sección INICIO de la enseñanza globalizada */
    public ?string $teachingStart = null;

    /** @var string Sección DESARROLLO de la enseñanza globalizada */
    public ?string $teachingContent = null;

    /** @var string Sección CIERRE de la enseñanza globalizada */
    public ?string $teachingEnd = null;

    public ?string $learning = null;

    public ?string $observations = null;

    public ?string $description = null;

    public ?int $pevaluacion_id = null;

    /**
     * Concatena los tres segmentos en el campo teaching completo.
     */
    public function composeTeaching(): ?string
    {
        return TeachingFormatter::compose(
            $this->teachingStart,
            $this->teachingContent,
            $this->teachingEnd,
        );
    }

    public function buildTeaching(): void
    {
        $this->teaching = $this->composeTeaching();
    }

    /**
     * Descompone el teaching completo en los tres segmentos delegando en
     * {@see TeachingFormatter::parseForEditing()} para garantizar cero pérdida
     * de texto y compatibilidad con el formato canónico (\n\n) y legacy.
     */
    protected function parseTeaching(): void
    {
        $parsed = TeachingFormatter::parseForEditing($this->teaching);

        $this->teachingStart = $parsed['INICIO'];
        $this->teachingContent = $parsed['DESARROLLO'];
        $this->teachingEnd = $parsed['CIERRE'];
    }

    public function rules()
    {
        $maxText = self::MAX_TEXT_FIELD_LENGTH;
        $maxTeaching = self::MAX_TEACHING_LENGTH;

        return [
            'finicial' => 'required|date',
            'ffinal' => 'required|date',
            'topic' => "required|string|max:{$maxText}",
            'thematic' => "required|string|max:{$maxText}",
            'references' => "required|string|max:{$maxText}",
            'teachingStart' => 'required|string',
            'teachingContent' => 'required|string',
            'teachingEnd' => 'required|string',
            'teaching' => "nullable|string|max:{$maxTeaching}",
            'learning' => "nullable|string|max:{$maxText}",
            'observations' => "required|string|max:{$maxText}",
            'description' => "nullable|string|max:{$maxText}",
        ];
    }

    public function messages()
    {
        $maxText = self::MAX_TEXT_FIELD_LENGTH;
        $maxTeaching = self::MAX_TEACHING_LENGTH;

        return [
            'teaching.max' => "La enseñanza no debe superar los {$maxTeaching} caracteres. Sintetiza el contenido (inicio, desarrollo y cierre).",
            'topic.max' => "El campo :attribute no debe superar los {$maxText} caracteres.",
            'thematic.max' => "El campo :attribute no debe superar los {$maxText} caracteres.",
            'references.max' => "El campo :attribute no debe superar los {$maxText} caracteres.",
            'learning.max' => "El campo :attribute no debe superar los {$maxText} caracteres.",
            'observations.max' => "El campo :attribute no debe superar los {$maxText} caracteres.",
            'description.max' => "El campo :attribute no debe superar los {$maxText} caracteres.",
        ];
    }

    /**
     * Devuelve la primera pestaña del formulario que contiene alguno de los campos con error.
     *
     * @param  array<int, string>  $errorKeys
     */
    public static function firstTabWithError(array $errorKeys): ?string
    {
        $normalized = array_map(
            fn (string $key) => str_starts_with($key, 'activityForm.') ? substr($key, strlen('activityForm.')) : $key,
            $errorKeys
        );

        foreach (self::TAB_FIELDS as $tab => $fields) {
            foreach ($fields as $field) {
                if (in_array($field, $normalized, true)) {
                    return $tab;
                }
            }
        }

        return null;
    }

    public function validationAttributes()
    {
        $comments = $this->getComponent()->list_comment ?? [];

        return [
            'finicial' => $comments['finicial'] ?? 'Fecha Inicial',
            'ffinal' => $comments['ffinal'] ?? 'Fecha Final',
            'topic' => $comments['topic'] ?? 'Tema',
            'thematic' => $comments['thematic'] ?? 'Tejido Temático',
            'references' => $comments['references'] ?? 'Referentes',
            'teachingStart' => $comments['teaching'] ?? 'INICIO - Enseñanza / Actividad Globalizada',
            'teachingContent' => $comments['teaching'] ?? 'DESARROLLO - Enseñanza / Actividad Globalizada',
            'teachingEnd' => $comments['teaching'] ?? 'CIERRE - Enseñanza / Actividad Globalizada',
            'learning' => $comments['learning'] ?? 'Aprendizaje',
            'observations' => $comments['observations'] ?? 'Observaciones',
            'description' => $comments['description'] ?? 'Actividad Evaluativa',
        ];
    }

    /**
     * Poblar el formulario desde un modelo Activity existente.
     */
    public function fillFromModel(Activity $activity): static
    {
        $this->finicial = $activity->finicial?->format('Y-m-d');
        $this->ffinal = $activity->ffinal?->format('Y-m-d');
        $this->topic = $activity->topic;
        $this->thematic = $activity->thematic;
        $this->references = $activity->references;
        $this->teaching = $activity->teaching;
        $this->parseTeaching();
        $this->learning = $activity->learning;
        $this->observations = $activity->observations;
        $this->description = $activity->description;
        $this->pevaluacion_id = $activity->pevaluacion_id;

        return $this;
    }

    /**
     * Poblar el formulario desde un array de datos (usado para copiar desde s2526).
     */
    public function fillFromArray(array $data): static
    {
        $this->finicial = $data['finicial'] ?? null;
        $this->ffinal = $data['ffinal'] ?? null;
        $this->topic = $data['topic'] ?? null;
        $this->thematic = $data['thematic'] ?? null;
        $this->references = $data['references'] ?? null;
        $this->teaching = $data['teaching'] ?? null;
        $this->parseTeaching();
        $this->learning = $data['learning'] ?? null;
        $this->observations = $data['observations'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->pevaluacion_id = $data['pevaluacion_id'] ?? null;

        return $this;
    }

    /**
     * Escribir los valores del formulario a un modelo Activity.
     */
    public function applyToModel(Activity $activity): Activity
    {
        // Construir el teaching completo desde los tres segmentos
        $this->buildTeaching();

        $activity->finicial = $this->finicial;
        $activity->ffinal = $this->ffinal;
        $activity->topic = $this->topic;
        $activity->thematic = $this->thematic;
        $activity->references = $this->references;
        $activity->teaching = ($this->teaching === '') ? null : $this->teaching;
        $activity->learning = ($this->learning === '') ? null : $this->learning;
        $activity->observations = $this->observations;
        $activity->description = ($this->description === '') ? null : $this->description;

        if ($this->pevaluacion_id) {
            $activity->pevaluacion_id = $this->pevaluacion_id;
        }

        return $activity;
    }
}
